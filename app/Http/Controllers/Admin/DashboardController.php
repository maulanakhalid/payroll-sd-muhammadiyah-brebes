<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Guru;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'total_gurus' => Guru::query()->count(),
            'today_attendances' => Attendance::query()->whereDate('tanggal', today())->count(),
            'pending_leave_requests' => LeaveRequest::query()
                ->where('status', 'WAITING_APPROVAL')
                ->count(),
            'waiting_payslips' => Payslip::query()
                ->where('status', 'WAITING_APPROVAL')
                ->count(),
        ];

        $recentLeaveRequests = LeaveRequest::query()
            ->with(['guru.user', 'approver'])
            ->latest()
            ->limit(5)
            ->get();
        $recentPayslips = Payslip::query()
            ->with(['guru.user', 'approver'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentLeaveRequests', 'recentPayslips'));
    }
}
