<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Guru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    private const STATUS_OPTIONS = ['Hadir', 'Terlambat', 'Alpa', 'Izin', 'Sakit', 'Cuti'];

    public function index(Request $request): View
    {
        $attendances = $this->filteredQuery($request)
            ->latest('tanggal')
            ->latest('jam_masuk')
            ->paginate(20)
            ->withQueryString();

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'statusOptions' => self::STATUS_OPTIONS,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)
            ->orderBy('tanggal')
            ->orderBy('guru_id');
        $fileName = 'rekap-presensi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Tanggal', 'Kode Guru', 'Nama Guru', 'Status', 'Jam Masuk', 'Jam Keluar', 'Keterangan'], ';');

            $query->chunk(500, function ($attendances) use ($handle): void {
                foreach ($attendances as $attendance) {
                    fputcsv($handle, [
                        $attendance->tanggal->format('Y-m-d'),
                        $attendance->guru->kode_guru,
                        $attendance->guru->user->name,
                        $attendance->status,
                        $attendance->jam_masuk ?? '-',
                        $attendance->jam_keluar ?? '-',
                        $attendance->keterangan_terlambat ?? '',
                    ], ';');
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(Request $request)
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);
        $query = Attendance::query()->with('guru.user');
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

        if (! empty($filters['date_from'])) {
            $query->whereDate('tanggal', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            if (
                ! empty($filters['date_from'])
                && strtotime($filters['date_to']) < strtotime($filters['date_from'])
            ) {
                throw ValidationException::withMessages([
                    'date_to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
                ]);
            }

            $query->whereDate('tanggal', '<=', $filters['date_to']);
        }

        return $query;
    }

    public function create(): View
    {
        return view('admin.attendances.create', [
            'gurus' => $this->guruOptions(),
            'statusOptions' => self::STATUS_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Attendance::query()->create($this->validatedData($request));

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Data presensi berhasil ditambahkan.');
    }

    public function edit(Attendance $attendance): View
    {
        return view('admin.attendances.edit', [
            'attendance' => $attendance,
            'gurus' => $this->guruOptions(),
            'statusOptions' => self::STATUS_OPTIONS,
        ]);
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $attendance->update($this->validatedData($request, $attendance));

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Data presensi berhasil diperbarui.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Data presensi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Attendance $attendance = null): array
    {
        return $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'tanggal' => [
                'required',
                'date',
                Rule::unique('attendances', 'tanggal')
                    ->where(fn ($query) => $query->where('guru_id', $request->input('guru_id')))
                    ->ignore($attendance?->id),
            ],
            'jam_masuk'              => ['nullable', 'date_format:H:i', 'required_with:jam_keluar'],
            'jam_keluar'             => ['nullable', 'date_format:H:i', 'after_or_equal:jam_masuk'],
            'status'                 => ['required', Rule::in(self::STATUS_OPTIONS)],
            'lat_masuk'              => ['nullable', 'numeric', 'between:-90,90'],
            'long_masuk'             => ['nullable', 'numeric', 'between:-180,180'],
            'lat_keluar'             => ['nullable', 'numeric', 'between:-90,90'],
            'long_keluar'            => ['nullable', 'numeric', 'between:-180,180'],
            'foto_masuk'             => ['nullable', 'string', 'max:255'],
            'foto_keluar'            => ['nullable', 'string', 'max:255'],
            'keterangan_terlambat'   => ['nullable', 'string', 'max:2000'],
            'keterangan_pulang_awal' => ['nullable', 'string', 'max:2000'],
        ], [
            'tanggal.unique' => 'Guru tersebut sudah memiliki data presensi pada tanggal ini.',
        ]);
    }

    private function guruOptions()
    {
        return Guru::query()->with('user')->orderBy('kode_guru')->get();
    }
}
