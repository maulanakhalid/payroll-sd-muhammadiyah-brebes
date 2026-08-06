<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Payslip;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'waiting_payslips' => Payslip::query()->where('status', 'WAITING_APPROVAL')->count(),
            'approved_this_month' => Payslip::query()
                ->whereNotNull('approved_at')
                ->whereYear('approved_at', now()->year)
                ->whereMonth('approved_at', now()->month)
                ->count(),
            'rejected_this_month' => Payslip::query()
                ->where('status', 'REJECTED')
                ->whereYear('rejected_at', now()->year)
                ->whereMonth('rejected_at', now()->month)
                ->count(),
        ];

        $pendingPayslips = Payslip::query()
            ->with(['guru.user', 'details'])
            ->where('status', 'WAITING_APPROVAL')
            ->latest('submitted_at')
            ->limit(8)
            ->get();

        return view('kepsek.dashboard', compact('stats', 'pendingPayslips'));
    }
}
