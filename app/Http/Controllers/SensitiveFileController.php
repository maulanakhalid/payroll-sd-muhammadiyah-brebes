<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SensitiveFileController extends Controller
{
    public function leaveAttachment(Request $request, LeaveRequest $leaveRequest): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin() || (int) $user->guru?->id === (int) $leaveRequest->guru_id,
            403,
        );

        return $this->response($leaveRequest->lampiran_path);
    }

    public function paymentProof(Request $request, Payslip $payslip): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin()
                || $user->isKepsek()
                || (int) $user->guru?->id === (int) $payslip->guru_id,
            403,
        );

        return $this->response($payslip->payment_proof_path);
    }

    public function attendancePhoto(Request $request, Attendance $attendance, string $kind): StreamedResponse
    {
        abort_unless(in_array($kind, ['masuk', 'keluar'], true), 404);

        $user = $request->user();
        abort_unless(
            $user->isAdmin() || (int) $user->guru?->id === (int) $attendance->guru_id,
            403,
        );

        return $this->response($kind === 'masuk' ? $attendance->foto_masuk : $attendance->foto_keluar);
    }

    public function buktiPulangAwal(Request $request, Attendance $attendance): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin() || (int) $user->guru?->id === (int) $attendance->guru_id,
            403,
        );

        return $this->response($attendance->bukti_pulang_awal);
    }

    private function response(?string $path): StreamedResponse
    {
        abort_unless($path, 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }

        abort(404);
    }
}
