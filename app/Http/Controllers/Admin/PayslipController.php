<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PayslipApprovedMail;
use App\Mail\PayslipPaidMail;
use App\Mail\PayslipSubmittedMail;
use App\Models\Guru;
use App\Models\Payslip;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PayslipController extends Controller
{
    private const STATUS_OPTIONS = [
        'DRAFT',
        'WAITING_APPROVAL',
        'APPROVED',
        'REJECTED',
        'PAID',
    ];

    public function index(Request $request): View
    {
        $payslips = $this->filteredQuery($request)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('guru_id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.payslips.index', [
            'payslips' => $payslips,
            'statusOptions' => self::STATUS_OPTIONS,
            'monthOptions' => $this->monthOptions(),
            'paymentDay' => Payslip::configuredPaymentDay(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('guru_id');
        $statusLabels = [
            'DRAFT' => 'Draft',
            'WAITING_APPROVAL' => 'Menunggu Persetujuan',
            'APPROVED' => 'Disetujui',
            'REJECTED' => 'Ditolak',
            'PAID' => 'Dibayar',
        ];
        $fileName = 'rekap-payroll-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query, $statusLabels): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Guru', 'Nama Guru', 'Bulan', 'Tahun', 'Kehadiran', 'Terlambat',
                'Total JTM', 'Gaji Bersih', 'Bank', 'Nomor Rekening', 'Nama Rekening',
                'Status', 'Disetujui Oleh', 'Tanggal Dibayar',
            ], ';');

            $query->chunk(500, function ($payslips) use ($handle, $statusLabels): void {
                foreach ($payslips as $payslip) {
                    fputcsv($handle, [
                        $payslip->guru->kode_guru,
                        $payslip->guru->user->name,
                        $payslip->bulan,
                        $payslip->tahun,
                        $payslip->total_kehadiran,
                        $payslip->total_terlambat,
                        $payslip->total_jtm,
                        (float) $payslip->total_gaji_bersih,
                        $payslip->guru->bank_name ?? '-',
                        $payslip->guru->bank_account_number ?? '-',
                        $payslip->guru->bank_account_name ?? '-',
                        $statusLabels[$payslip->status] ?? $payslip->status,
                        $payslip->approver?->name ?? '-',
                        $payslip->paid_at?->format('Y-m-d H:i') ?? '-',
                    ], ';');
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(Request $request)
    {
        $query = Payslip::query()->with(['guru.user', 'approver']);
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->whereHas('guru', function ($query) use ($search): void {
                $query
                    ->where('kode_guru', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        if (in_array($request->input('status'), self::STATUS_OPTIONS, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('bulan')) {
            $request->validate(['bulan' => ['integer', 'between:1,12']]);
            $query->where('bulan', $request->integer('bulan'));
        }

        if ($request->filled('tahun')) {
            $request->validate(['tahun' => ['integer', 'between:2000,2100']]);
            $query->where('tahun', $request->integer('tahun'));
        }

        return $query;
    }

    public function create(): View
    {
        return view('admin.payslips.create', [
            'gurus' => $this->guruOptions(),
            'monthOptions' => $this->monthOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Payslip::query()->create([
            ...$this->validatedData($request),
            'status' => 'DRAFT',
            'submitted_at' => null,
            'approved_by' => null,
            'approved_at' => null,
            'rejected_at' => null,
            'rejection_note' => null,
            'paid_at' => null,
            'payment_proof_path' => null,
            'payment_note' => null,
        ]);

        return redirect()
            ->route('admin.payslips.index')
            ->with('success', 'Slip gaji manual berhasil dibuat sebagai draft.');
    }

    public function edit(Payslip $payslip): View
    {
        $payslip->load(['guru.user', 'details', 'approver']);

        return view('admin.payslips.edit', [
            'payslip' => $payslip,
            'gurus' => $this->guruOptions(),
            'monthOptions' => $this->monthOptions(),
            'statusOptions' => self::STATUS_OPTIONS,
        ]);
    }

    public function update(Request $request, Payslip $payslip): RedirectResponse
    {
        $validated = $this->validatedData($request, $payslip);

        DB::transaction(function () use ($payslip, $validated): void {
            $lockedPayslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->id);

            if (! in_array($lockedPayslip->status, ['DRAFT', 'REJECTED'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya slip draft atau yang ditolak yang dapat diubah.',
                ]);
            }

            $lockedPayslip->update($validated);
        }, 3);

        return redirect()
            ->route('admin.payslips.index')
            ->with('success', 'Slip gaji berhasil diperbarui.');
    }

    public function destroy(Payslip $payslip): RedirectResponse
    {
        $proofPath = DB::transaction(function () use ($payslip): ?string {
            $lockedPayslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->id);

            if (! in_array($lockedPayslip->status, ['DRAFT', 'REJECTED'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya slip draft atau yang ditolak yang dapat dihapus.',
                ]);
            }

            $proofPath = $lockedPayslip->payment_proof_path;
            $lockedPayslip->delete();

            return $proofPath;
        }, 3);

        if ($proofPath) {
            foreach (['local', 'public'] as $disk) {
                Storage::disk($disk)->delete($proofPath);
            }
        }

        return redirect()
            ->route('admin.payslips.index')
            ->with('success', 'Slip gaji berhasil dihapus.');
    }

    public function generate(Request $request, PayrollService $payrollService): RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);

        $result = $payrollService->generate(
            (int) $validated['bulan'],
            (int) $validated['tahun'],
        );

        return redirect()
            ->route('admin.payslips.index', [
                'bulan' => $validated['bulan'],
                'tahun' => $validated['tahun'],
            ])
            ->with(
                'success',
                "Gaji berhasil dihitung untuk {$result['generated']} guru; {$result['skipped']} slip non-draft dilewati.",
            );
    }

    public function submit(Payslip $payslip): RedirectResponse
    {
        DB::transaction(function () use ($payslip): void {
            $lockedPayslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->id);

            if (! in_array($lockedPayslip->status, ['DRAFT', 'REJECTED'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya slip draft atau yang ditolak yang dapat diajukan.',
                ]);
            }

            $details = $lockedPayslip->details()->lockForUpdate()->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'details' => 'Tambahkan minimal satu rincian sebelum slip diajukan.',
                ]);
            }

            $lockedPayslip->synchronizeNetTotal($details);
            $lockedPayslip->update([
                'status' => 'WAITING_APPROVAL',
                'submitted_at' => now(),
                'approved_by' => null,
                'approved_at' => null,
                'rejected_at' => null,
                'rejection_note' => null,
            ]);
        }, 3);

        try {
            $payslip->refresh()->load('guru.user');
            $recipients = User::query()
                ->where('role', 'kepsek')
                ->when($payslip->guru->user->role === 'kepsek', fn ($query) => $query->whereKeyNot($payslip->guru->user_id))
                ->pluck('email');

            if ($recipients->isNotEmpty()) {
                Mail::to($recipients->all())->send(new PayslipSubmittedMail($payslip));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return back()->with('success', 'Slip gaji berhasil diajukan ke kepala sekolah.');
    }

    public function approve(Request $request, Payslip $payslip): RedirectResponse
    {
        DB::transaction(function () use ($request, $payslip): void {
            $lockedPayslip = Payslip::query()
                ->with('guru.user')
                ->lockForUpdate()
                ->findOrFail($payslip->id);

            if ($lockedPayslip->guru->user->role !== 'kepsek') {
                throw ValidationException::withMessages([
                    'status' => 'Admin hanya memproses persetujuan slip kepala sekolah. Slip guru tetap menunggu persetujuan kepala sekolah.',
                ]);
            }

            if ($lockedPayslip->status !== 'WAITING_APPROVAL') {
                throw ValidationException::withMessages([
                    'status' => 'Slip ini sudah diproses atau belum diajukan.',
                ]);
            }

            $details = $lockedPayslip->details()->lockForUpdate()->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'details' => 'Slip tidak memiliki rincian dan tidak dapat disetujui.',
                ]);
            }

            $calculatedTotal = $lockedPayslip->calculatedNetTotal($details);

            if (round((float) $lockedPayslip->total_gaji_bersih, 2) !== $calculatedTotal) {
                throw ValidationException::withMessages([
                    'details' => 'Total slip tidak konsisten dengan rinciannya. Generate atau perbarui ulang slip ini.',
                ]);
            }

            $lockedPayslip->update([
                'status' => 'APPROVED',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejected_at' => null,
                'rejection_note' => null,
            ]);
        }, 3);

        try {
            $payslip->load('guru.user');
            Mail::to($payslip->guru->user->email)->send(new PayslipApprovedMail($payslip->refresh()));
        } catch (Throwable $exception) {
            report($exception);
        }

        return back()->with('success', 'Slip kepala sekolah berhasil disetujui.');
    }

    public function uploadPaymentProof(Request $request, Payslip $payslip): RedirectResponse
    {
        $validated = $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'payment_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $newProofPath = $request->file('payment_proof')->store('bukti-transfer', 'local');
        $oldProofPath = $payslip->payment_proof_path;

        try {
            DB::transaction(function () use ($payslip, $validated, $newProofPath): void {
                $lockedPayslip = Payslip::query()
                    ->with('guru')
                    ->lockForUpdate()
                    ->findOrFail($payslip->id);

                if ($lockedPayslip->status !== 'APPROVED') {
                    throw ValidationException::withMessages([
                        'status' => 'Bukti transfer hanya dapat diunggah untuk slip yang sudah disetujui.',
                    ]);
                }

                if (! $lockedPayslip->guru->hasBankAccount()) {
                    throw ValidationException::withMessages([
                        'bank_account' => 'Lengkapi data rekening guru sebelum mencatat pembayaran.',
                    ]);
                }

                $lockedPayslip->update([
                    'status' => 'PAID',
                    'paid_at' => now(),
                    'payment_proof_path' => $newProofPath,
                    'payment_note' => $validated['payment_note'] ?? null,
                ]);
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newProofPath);

            throw $exception;
        }

        if ($oldProofPath && $oldProofPath !== $newProofPath) {
            foreach (['local', 'public'] as $disk) {
                Storage::disk($disk)->delete($oldProofPath);
            }
        }

        try {
            $payslip->refresh()->load('guru.user');
            Mail::to($payslip->guru->user->email)->send(new PayslipPaidMail($payslip));
        } catch (Throwable $exception) {
            report($exception);
        }

        return back()->with('success', 'Bukti transfer tersimpan dan slip ditandai dibayar.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Payslip $payslip = null): array
    {
        return $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => [
                'required',
                'integer',
                'between:2000,2100',
                Rule::unique('payslips', 'tahun')
                    ->where(fn ($query) => $query
                        ->where('guru_id', $request->input('guru_id'))
                        ->where('bulan', $request->input('bulan')))
                    ->ignore($payslip?->id),
            ],
            'total_kehadiran' => ['required', 'integer', 'min:0', 'max:366'],
            'total_terlambat' => ['required', 'integer', 'min:0', 'max:366'],
            'total_jtm' => ['required', 'integer', 'min:0', 'max:1000'],
            'total_gaji_bersih' => ['required', 'numeric', 'between:-9999999999999.99,9999999999999.99'],
        ], [
            'tahun.unique' => 'Slip gaji guru untuk bulan dan tahun tersebut sudah ada.',
        ]);
    }

    private function guruOptions()
    {
        return Guru::query()->with('user')->orderBy('kode_guru')->get();
    }

    /**
     * @return array<int, string>
     */
    private function monthOptions(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }
}
