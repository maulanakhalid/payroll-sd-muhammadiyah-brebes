<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Guru;
use App\Models\LeaveRequest;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class MarkAlpaAttendances extends Command
{
    protected $signature = 'attendance:mark-alpa {--date= : Tanggal yang diproses (Y-m-d), default hari ini}';

    protected $description = 'Tandai guru yang tidak presensi sebagai Alpa (atau Izin/Sakit/Cuti bila ada pengajuan disetujui) pada hari mengajar mereka';

    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function handle(): int
    {
        $date = $this->option('date')
            ? CarbonImmutable::parse($this->option('date'))
            : CarbonImmutable::today();
        $attendanceEndTime = Setting::query()->where('key', 'attendance_end_time')->value('value') ?? '14:00:00';

        if ($date->isToday() && now()->format('H:i:s') <= $attendanceEndTime) {
            $this->info('Belum melewati batas akhir presensi pukul '.substr($attendanceEndTime, 0, 5).'. Tidak ada data yang diubah.');

            return self::SUCCESS;
        }

        $dayName = self::DAY_NAMES[$date->dayOfWeekIso];
        $marked = ['Alpa' => 0, 'Izin' => 0, 'Sakit' => 0, 'Cuti' => 0];
        $skipped = 0;

        Guru::query()
            ->whereHas('schedules', fn ($query) => $query->where('hari', $dayName))
            ->orderBy('id')
            ->chunkById(100, function ($gurus) use ($date, &$marked, &$skipped): void {
                foreach ($gurus as $guru) {
                    $attendance = Attendance::query()
                        ->where('guru_id', $guru->id)
                        ->whereDate('tanggal', $date)
                        ->first();

                    if ($attendance && ($attendance->jam_keluar || in_array($attendance->status, ['Izin', 'Sakit', 'Cuti'], true))) {
                        $skipped++;

                        continue;
                    }

                    if ($attendance) {
                        $attendance->update([
                            'status' => 'Alpa',
                            'keterangan_terlambat' => 'Ditandai Alpa otomatis karena tidak melakukan presensi pulang sampai batas akhir.',
                        ]);
                        $marked['Alpa']++;

                        continue;
                    }

                    $approvedLeave = LeaveRequest::query()
                        ->where('guru_id', $guru->id)
                        ->where('status', 'APPROVED')
                        ->whereDate('tanggal_mulai', '<=', $date)
                        ->whereDate('tanggal_selesai', '>=', $date)
                        ->first();

                    $status = $approvedLeave?->jenis ?? 'Alpa';

                    Attendance::query()->create([
                        'guru_id' => $guru->id,
                        'tanggal' => $date->toDateString(),
                        'status' => $status,
                        'keterangan_terlambat' => $approvedLeave
                            ? "Otomatis dari pengajuan izin #{$approvedLeave->id} yang disetujui."
                            : 'Ditandai Alpa otomatis karena tidak melengkapi presensi masuk dan pulang pada hari mengajar.',
                    ]);

                    $marked[$status]++;
                }
            });

        $this->info(sprintf(
            '%s (%s): %d Alpa, %d Izin, %d Sakit, %d Cuti dibuat/diperbarui; %d presensi lengkap dilewati.',
            $date->toDateString(),
            $dayName,
            $marked['Alpa'],
            $marked['Izin'],
            $marked['Sakit'],
            $marked['Cuti'],
            $skipped,
        ));

        return self::SUCCESS;
    }
}
