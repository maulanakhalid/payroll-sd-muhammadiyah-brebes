<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    private const DAY_OPTIONS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function index(Request $request): View
    {
        $query = Schedule::query()->with('guru.user');
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('mata_pelajaran', 'like', "%{$search}%")
                    ->orWhere('kelas', 'like', "%{$search}%")
                    ->orWhereHas('guru', function ($query) use ($search): void {
                        $query
                            ->where('kode_guru', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        if (in_array($request->input('hari'), self::DAY_OPTIONS, true)) {
            $query->where('hari', $request->input('hari'));
        }

        $schedules = $query
            ->orderByRaw(
                "CASE hari
                    WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3
                    WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6
                    WHEN 'Minggu' THEN 7 ELSE 8 END",
            )
            ->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'hariOptions' => self::DAY_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.create', [
            'gurus' => $this->guruOptions(),
            'hariOptions' => self::DAY_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Schedule::query()->create($this->validatedData($request));

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal mengajar berhasil ditambahkan.');
    }

    public function edit(Schedule $schedule): View
    {
        return view('admin.schedules.edit', [
            'schedule' => $schedule,
            'gurus' => $this->guruOptions(),
            'hariOptions' => self::DAY_OPTIONS,
        ]);
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $schedule->update($this->validatedData($request));

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal mengajar berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal mengajar berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'hari' => ['required', Rule::in(self::DAY_OPTIONS)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'mata_pelajaran' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'jtm' => ['required', 'integer', 'min:1', 'max:24'],
        ]);
    }

    private function guruOptions()
    {
        return Guru::query()->with('user')->orderBy('kode_guru')->get();
    }
}
