<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $guru = $request->user()->guru;
        $todayAttendance = Attendance::query()
            ->where('guru_id', $guru->id)
            ->whereDate('tanggal', today())
            ->first();

        $attendanceCount = Attendance::query()
            ->where('guru_id', $guru->id)
            ->whereYear('tanggal', now()->year)
            ->whereMonth('tanggal', now()->month)
            ->whereIn('status', ['Hadir', 'Terlambat'])
            ->count();

        $pendingLeaveCount = LeaveRequest::query()
            ->where('guru_id', $guru->id)
            ->where('status', 'WAITING_APPROVAL')
            ->count();

        $day = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ][now()->format('l')];

        $todaySchedules = Schedule::query()
            ->where('guru_id', $guru->id)
            ->where('hari', $day)
            ->orderBy('jam_mulai')
            ->get();

        return view('guru.dashboard', compact(
            'guru',
            'todayAttendance',
            'attendanceCount',
            'pendingLeaveCount',
            'todaySchedules',
        ));
    }
}
