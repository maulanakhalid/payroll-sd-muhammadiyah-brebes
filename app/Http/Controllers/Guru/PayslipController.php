<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Payslip;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PayslipController extends Controller
{
    public function index(Request $request): View
    {
        $payslips = Payslip::query()
            ->where('guru_id', $request->user()->guru->id)
            ->latest('tahun')
            ->latest('bulan')
            ->paginate(10);
        $paymentDay = Payslip::configuredPaymentDay();

        return view('guru.payslips.index', compact('payslips', 'paymentDay'));
    }

    public function show(Request $request, Payslip $payslip): View
    {
        $this->assertOwnedByTeacher($request, $payslip);

        $payslip->load('details');
        $paymentDay = Payslip::configuredPaymentDay();

        return view('guru.payslips.show', compact('payslip', 'paymentDay'));
    }

    public function followUp(Request $request, Payslip $payslip): RedirectResponse
    {
        $this->assertOwnedByTeacher($request, $payslip);

        DB::transaction(function () use ($payslip): void {
            $lockedPayslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->id);

            if (! $lockedPayslip->canBeFollowedUpByTeacher()) {
                throw ValidationException::withMessages([
                    'payment' => 'Follow up hanya tersedia untuk slip yang sudah jatuh tempo, disetujui, dan belum dibayar.',
                ]);
            }

            $lockedPayslip->update([
                'payment_followed_up_at' => now(),
            ]);
        }, 3);

        try {
            $payslip->refresh()->load('guru.user');
            $recipients = User::query()->where('role', 'admin')->pluck('email');

            if ($recipients->isNotEmpty()) {
                $period = \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)
                    ->translatedFormat('F Y');

                Mail::raw(
                    "{$payslip->guru->user->name} meminta pembayaran slip gaji periode {$period} segera diproses.",
                    fn ($message) => $message
                        ->to($recipients->all())
                        ->subject('Follow up pembayaran slip gaji'),
                );
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return back()->with('success', 'Follow up pembayaran sudah dikirim ke admin.');
    }

    public function pdf(Request $request, Payslip $payslip): Response
    {
        $this->assertOwnedByTeacher($request, $payslip);
        $this->assertDownloadable($payslip);

        $payslip->load(['guru.user', 'details', 'approver']);

        $fileName = sprintf(
            'slip-gaji-%s-%02d-%d.pdf',
            $payslip->guru->kode_guru,
            $payslip->bulan,
            $payslip->tahun,
        );

        return Pdf::loadView('guru.payslips.pdf', compact('payslip'))
            ->setPaper('a4')
            ->download($fileName);
    }

    private function assertOwnedByTeacher(Request $request, Payslip $payslip): void
    {
        abort_unless(
            $payslip->guru_id === $request->user()->guru->id,
            404,
        );
    }

    private function assertDownloadable(Payslip $payslip): void
    {
        abort_unless(in_array($payslip->status, ['APPROVED', 'PAID'], true), 404);
    }
}
