<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Mail\PayslipApprovedMail;
use App\Models\Payslip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PayslipApprovalController extends Controller
{
    private const FILTER_STATUSES = ['WAITING_APPROVAL', 'APPROVED', 'REJECTED', 'PAID'];

    public function index(Request $request): View
    {
        $query = Payslip::query()->with(['guru.user', 'approver']);
        $search = $request->string('q')->trim()->toString();
        $status = $request->input('status', 'WAITING_APPROVAL');

        if ($search !== '') {
            $query->whereHas('guru', function ($query) use ($search): void {
                $query
                    ->where('kode_guru', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        if (in_array($status, self::FILTER_STATUSES, true)) {
            $query->where('status', $status);
        } elseif ($status !== 'all') {
            $query->where('status', 'WAITING_APPROVAL');
            $status = 'WAITING_APPROVAL';
        }

        if ($request->filled('bulan')) {
            $request->validate(['bulan' => ['integer', 'between:1,12']]);
            $query->where('bulan', $request->integer('bulan'));
        }

        if ($request->filled('tahun')) {
            $request->validate(['tahun' => ['integer', 'between:2000,2100']]);
            $query->where('tahun', $request->integer('tahun'));
        }

        $payslips = $query
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('kepsek.payslips.index', [
            'payslips' => $payslips,
            'selectedStatus' => $status,
            'statusOptions' => self::FILTER_STATUSES,
        ]);
    }

    public function show(Payslip $payslip): View
    {
        $payslip->load(['guru.user', 'details', 'approver']);

        return view('kepsek.payslips.show', compact('payslip'));
    }

    public function approve(Request $request, Payslip $payslip): RedirectResponse
    {
        DB::transaction(function () use ($request, $payslip): void {
            $lockedPayslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->id);
            $this->assertWaiting($lockedPayslip);
            $this->assertNotOwnPayslip($request, $lockedPayslip);
            $details = $lockedPayslip->details()->lockForUpdate()->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'details' => 'Slip tidak memiliki rincian dan tidak dapat disetujui.',
                ]);
            }

            $calculatedTotal = $lockedPayslip->calculatedNetTotal($details);

            if (round((float) $lockedPayslip->total_gaji_bersih, 2) !== $calculatedTotal) {
                throw ValidationException::withMessages([
                    'details' => 'Total slip tidak konsisten dengan rinciannya. Minta admin mengajukan ulang.',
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

        return redirect()
            ->route('kepsek.payslips.show', $payslip)
            ->with('success', 'Slip gaji berhasil disetujui.');
    }

    public function reject(Request $request, Payslip $payslip): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $payslip, $validated): void {
            $lockedPayslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->id);
            $this->assertWaiting($lockedPayslip);
            $this->assertNotOwnPayslip($request, $lockedPayslip);

            $lockedPayslip->update([
                'status' => 'REJECTED',
                'approved_by' => $request->user()->id,
                'approved_at' => null,
                'rejected_at' => now(),
                'rejection_note' => $validated['rejection_note'],
            ]);
        }, 3);

        return redirect()
            ->route('kepsek.payslips.show', $payslip)
            ->with('success', 'Slip gaji berhasil ditolak.');
    }

    private function assertWaiting(Payslip $payslip): void
    {
        if ($payslip->status !== 'WAITING_APPROVAL') {
            throw ValidationException::withMessages([
                'status' => 'Slip ini sudah diproses atau belum diajukan.',
            ]);
        }
    }

    private function assertNotOwnPayslip(Request $request, Payslip $payslip): void
    {
        $guru = $request->user()->guru;

        if ($guru && (int) $payslip->guru_id === (int) $guru->id) {
            throw ValidationException::withMessages([
                'status' => 'Kepala sekolah tidak dapat menyetujui atau menolak slip gajinya sendiri.',
            ]);
        }
    }
}
