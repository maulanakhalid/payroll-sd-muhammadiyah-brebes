<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __invoke(Request $request): View
    {
        $dayOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $schedules = Schedule::query()
            ->where('guru_id', $request->user()->guru->id)
            ->get()
            ->sortBy(fn (Schedule $schedule): string => sprintf(
                '%02d-%s',
                (($dayIndex = array_search($schedule->hari, $dayOrder, true)) === false ? 99 : $dayIndex),
                $schedule->jam_mulai,
            ))
            ->groupBy('hari');

        return view('guru.schedules.index', compact('schedules', 'dayOrder'));
    }
}
