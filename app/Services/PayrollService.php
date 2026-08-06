<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Guru;
use App\Models\GuruSalaryComponent;
use App\Models\Payslip;
use App\Models\SalaryComponent;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    /**
     * @return array{generated: int, skipped: int}
     */
    public function generate(int $month, int $year): array
    {
        $components = SalaryComponent::query()->orderBy('id')->get();
        $latePenalty = (float) (Setting::query()
            ->where('key', 'late_penalty_per_incident')
            ->value('value') ?? 0);
        $alpaPenalty = (float) (Setting::query()
            ->where('key', 'alpa_penalty_per_day')
            ->value('value') ?? 0);
        $result = ['generated' => 0, 'skipped' => 0];

        Guru::query()
            ->with(['schedules:id,guru_id,jtm'])
            ->orderBy('id')
            ->chunkById(100, function ($gurus) use ($components, $latePenalty, $alpaPenalty, $month, $year, &$result): void {
                $guruIds = $gurus->pluck('id');

                $attendanceTotals = Attendance::query()
                    ->select('guru_id')
                    ->selectRaw(
                        'SUM(CASE WHEN status = ? AND jam_masuk IS NOT NULL AND jam_keluar IS NOT NULL THEN 1 ELSE 0 END) AS total_hadir',
                        ['Hadir'],
                    )
                    ->selectRaw(
                        'SUM(CASE WHEN status = ? AND jam_masuk IS NOT NULL AND jam_keluar IS NOT NULL THEN 1 ELSE 0 END) AS total_terlambat',
                        ['Terlambat'],
                    )
                    ->selectRaw(
                        'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS total_alpa',
                        ['Alpa'],
                    )
                    ->whereIn('guru_id', $guruIds)
                    ->whereMonth('tanggal', $month)
                    ->whereYear('tanggal', $year)
                    ->groupBy('guru_id')
                    ->get()
                    ->keyBy('guru_id');

                $overrides = GuruSalaryComponent::query()
                    ->whereIn('guru_id', $guruIds)
                    ->get()
                    ->keyBy(fn (GuruSalaryComponent $override): string => $override->guru_id.':'.$override->salary_component_id);

                foreach ($gurus as $guru) {
                    $totals = $attendanceTotals->get($guru->id);
                    $totalPresent = (int) ($totals?->total_hadir ?? 0);
                    $totalLate = (int) ($totals?->total_terlambat ?? 0);
                    $totalAlpa = (int) ($totals?->total_alpa ?? 0);
                    $totalJtm = (int) $guru->schedules->sum('jtm') * 4;

                    $generated = DB::transaction(function () use (
                        $guru,
                        $components,
                        $overrides,
                        $latePenalty,
                        $alpaPenalty,
                        $month,
                        $year,
                        $totalPresent,
                        $totalLate,
                        $totalAlpa,
                        $totalJtm,
                    ): bool {
                        $payslip = Payslip::query()
                            ->where('guru_id', $guru->id)
                            ->where('bulan', $month)
                            ->where('tahun', $year)
                            ->lockForUpdate()
                            ->first();

                        if ($payslip && $payslip->status !== 'DRAFT') {
                            return false;
                        }

                        $workflowReset = [
                            'total_kehadiran' => $totalPresent,
                            'total_terlambat' => $totalLate,
                            'total_jtm' => $totalJtm,
                            'status' => 'DRAFT',
                            'submitted_at' => null,
                            'approved_by' => null,
                            'approved_at' => null,
                            'rejected_at' => null,
                            'rejection_note' => null,
                        ];

                        if ($payslip) {
                            $payslip->update($workflowReset);
                        } else {
                            $payslip = Payslip::query()->create([
                                'guru_id' => $guru->id,
                                'bulan' => $month,
                                'tahun' => $year,
                                ...$workflowReset,
                            ]);
                        }

                        $payslip->details()->delete();
                        $netTotal = 0.0;

                        foreach ($components as $component) {
                            if ($component->jenis === 'TETAP' && $this->isHonorer($guru)) {
                                continue;
                            }

                            $override = $overrides->get($guru->id.':'.$component->id);
                            $nominal = $override?->nominal_override !== null
                                ? (float) $override->nominal_override
                                : (float) $component->default_nominal;

                            $calculatedNominal = match ($component->jenis) {
                                'TETAP' => $nominal,
                                'PER_HARI' => $nominal * $totalPresent,
                                'PER_JTM' => $nominal * $totalJtm,
                                'POTONGAN' => -abs($nominal),
                                default => 0.0,
                            };

                            if ($calculatedNominal == 0.0) {
                                continue;
                            }

                            $payslip->details()->create([
                                'nama_komponen' => $component->nama_komponen,
                                'jenis' => $calculatedNominal > 0 ? 'PENAMBAHAN' : 'POTONGAN',
                                'nominal' => round(abs($calculatedNominal), 2),
                            ]);
                            $netTotal += $calculatedNominal;
                        }

                        if ($totalLate > 0 && $latePenalty > 0) {
                            $penaltyTotal = $totalLate * $latePenalty;
                            $payslip->details()->create([
                                'nama_komponen' => 'Denda Keterlambatan',
                                'jenis' => 'POTONGAN',
                                'nominal' => round($penaltyTotal, 2),
                            ]);
                            $netTotal -= $penaltyTotal;
                        }

                        if ($totalAlpa > 0 && $alpaPenalty > 0) {
                            $alpaTotal = $totalAlpa * $alpaPenalty;
                            $payslip->details()->create([
                                'nama_komponen' => 'Potongan Alpa',
                                'jenis' => 'POTONGAN',
                                'nominal' => round($alpaTotal, 2),
                            ]);
                            $netTotal -= $alpaTotal;
                        }

                        $payslip->update(['total_gaji_bersih' => round($netTotal, 2)]);

                        return true;
                    }, 3);

                    $result[$generated ? 'generated' : 'skipped']++;
                }
            });

        return $result;
    }

    private function isHonorer(Guru $guru): bool
    {
        return strcasecmp($guru->status_pegawai, 'Honorer') === 0;
    }
}
