<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::query()->orderBy('id')->paginate(20);

        return view('admin.settings.index', compact('settings'));
    }

    public function edit(Setting $setting): View
    {
        return view('admin.settings.edit', compact('setting'));
    }

    public function update(Request $request, Setting $setting): RedirectResponse
    {
        $rules = match ($setting->key) {
            'school_latitude' => ['required', 'numeric', 'between:-90,90'],
            'school_longitude' => ['required', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['required', 'integer', 'between:1,100000'],
            'attendance_late_tolerance_minutes' => ['required', 'integer', 'between:0,720'],
            'salary_payment_day' => ['required', 'integer', 'between:1,31'],
            'late_penalty_per_incident' => ['required', 'numeric', 'between:0,9999999999999.99'],
            'attendance_start_time', 'attendance_end_time' => [
                'required',
                'regex:/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',
            ],
            'attendance_work_days' => [
                'required',
                'regex:/^[1-7](?:,[1-7])*$/',
            ],
            default => ['required', 'string', 'max:5000'],
        };

        $validated = $request->validate(['value' => $rules]);
        $value = (string) $validated['value'];

        if (in_array($setting->key, ['attendance_start_time', 'attendance_end_time'], true) && strlen($value) === 5) {
            $value .= ':00';
        }

        if ($setting->key === 'attendance_work_days') {
            $value = collect(explode(',', $value))
                ->map(fn (string $day): int => (int) $day)
                ->unique()
                ->sort()
                ->implode(',');
        }

        if (in_array($setting->key, ['attendance_start_time', 'attendance_end_time'], true)) {
            $otherKey = $setting->key === 'attendance_start_time' ? 'attendance_end_time' : 'attendance_start_time';
            $otherValue = Setting::query()->where('key', $otherKey)->value('value');
            $start = $setting->key === 'attendance_start_time' ? $value : $otherValue;
            $end = $setting->key === 'attendance_end_time' ? $value : $otherValue;

            if ($start !== null && $end !== null && $start >= $end) {
                return back()->withErrors([
                    'value' => 'Jam mulai presensi harus lebih awal daripada batas akhir presensi.',
                ])->withInput();
            }
        }

        $setting->update(['value' => $value]);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Nilai pengaturan berhasil diperbarui.');
    }
}
