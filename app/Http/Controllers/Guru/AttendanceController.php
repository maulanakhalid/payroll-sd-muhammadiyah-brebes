<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Setting;
use App\Services\FaceMatchService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $attendances = Attendance::query()
            ->where('guru_id', $request->user()->guru->id)
            ->latest('tanggal')
            ->paginate(12);

        return view('guru.attendance.index', compact('attendances'));
    }

    public function create(Request $request): View
    {
        $guru = $request->user()->guru;
        $workDays = $this->workDaysFromSetting(Setting::where('key', 'attendance_work_days')->value('value'));
        $workStartTime   = Setting::where('key', 'attendance_start_time')->value('value') ?? '07:00:00';
        $workEndTime     = Setting::where('key', 'attendance_end_time')->value('value') ?? '14:00:00';
        $workHoursStart  = Setting::where('key', 'work_start_time')->value('value') ?? '07:00:00';
        $workHoursEnd    = Setting::where('key', 'work_end_time')->value('value') ?? '15:00:00';
        $todayAttendance = Attendance::query()
            ->where('guru_id', $guru->id)
            ->whereDate('tanggal', today())
            ->first();

        return view('guru.attendance.create', [
            'todayAttendance'      => $todayAttendance,
            'schoolLat'            => (float) (Setting::where('key', 'school_latitude')->value('value') ?? -6.2),
            'schoolLong'           => (float) (Setting::where('key', 'school_longitude')->value('value') ?? 106.816666),
            'maxRadius'            => (float) (Setting::where('key', 'attendance_radius_meters')->value('value') ?? 100),
            'faceDescriptor'       => $guru->face_descriptor,
            'faceThreshold'        => (float) (Setting::where('key', 'face_match_threshold')->value('value') ?? 0.5),
            'workStartTime'        => $workStartTime,
            'workEndTime'          => $workEndTime,
            'workHoursStart'       => $workHoursStart,
            'workHoursEnd'         => $workHoursEnd,
            'lateToleranceMinutes' => (int) (Setting::where('key', 'attendance_late_tolerance_minutes')->value('value') ?? 30),
            'workDayLabel'         => $this->workDayLabel($workDays),
            'attendanceWindowOpen' => in_array((int) today()->dayOfWeekIso, $workDays, true)
                && $this->isWithinAttendanceWindow(now()->format('H:i:s'), $workStartTime, $workEndTime),
        ]);
    }

    public function store(Request $request, FaceMatchService $faceMatchService): RedirectResponse
    {
        $validated = $request->validate([
            'latitude'               => ['required', 'numeric', 'between:-90,90'],
            'longitude'              => ['required', 'numeric', 'between:-180,180'],
            'photo'                  => ['required', 'string', 'max:4000000', 'starts_with:data:image/jpeg;base64,'],
            'face_descriptor'        => ['required', 'string'],
            'keterangan_pulang_awal' => ['nullable', 'string', 'max:2000'],
            'bukti_pulang_awal'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'photo.required'          => 'Foto selfie wajib diambil dari kamera.',
            'photo.starts_with'       => 'Format foto dari kamera tidak valid.',
            'face_descriptor.required'=> 'Validasi wajah belum selesai. Ambil ulang foto presensi.',
        ]);

        $guru = $request->user()->guru;
        $submittedDescriptor = json_decode($validated['face_descriptor'], true);

        if (
            ! is_array($submittedDescriptor)
            || count($submittedDescriptor) !== FaceMatchService::DESCRIPTOR_LENGTH
            || ! $guru->hasFaceId()
        ) {
            throw ValidationException::withMessages([
                'face_descriptor' => 'Data wajah tidak valid. Ambil ulang foto presensi.',
            ]);
        }

        $matchThreshold = (float) (Setting::where('key', 'face_match_threshold')->value('value') ?? 0.5);

        if (! $faceMatchService->isMatch($guru->face_descriptor, $submittedDescriptor, $matchThreshold)) {
            throw ValidationException::withMessages([
                'face_descriptor' => 'Wajah tidak cocok dengan Face ID terdaftar. Presensi ditolak.',
            ]);
        }

        $schoolLat  = (float) (Setting::where('key', 'school_latitude')->value('value') ?? -6.2);
        $schoolLong = (float) (Setting::where('key', 'school_longitude')->value('value') ?? 106.816666);
        $maxRadius  = (float) (Setting::where('key', 'attendance_radius_meters')->value('value') ?? 100);
        $distance   = $this->calculateDistance(
            $schoolLat,
            $schoolLong,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
        );

        if ($distance > $maxRadius) {
            throw ValidationException::withMessages([
                'location' => 'Anda berada di luar area sekolah (jarak '.round($distance).' meter).',
            ]);
        }

        $startTime            = Setting::where('key', 'attendance_start_time')->value('value') ?? '07:00:00';
        $endTime              = Setting::where('key', 'attendance_end_time')->value('value') ?? '14:00:00';
        $workHoursStart       = Setting::where('key', 'work_start_time')->value('value') ?? '07:00:00';
        $workHoursEnd         = Setting::where('key', 'work_end_time')->value('value') ?? '15:00:00';
        $lateToleranceMinutes = (int) (Setting::where('key', 'attendance_late_tolerance_minutes')->value('value') ?? 30);
        $workDays             = $this->workDaysFromSetting(Setting::where('key', 'attendance_work_days')->value('value'));

        if (! in_array((int) today()->dayOfWeekIso, $workDays, true)) {
            throw ValidationException::withMessages([
                'attendance' => 'Presensi hanya dibuka pada hari kerja aktif: '.$this->workDayLabel($workDays).'.',
            ]);
        }

        $submissionTime = now()->format('H:i:s');

        if (! $this->isWithinAttendanceWindow($submissionTime, $startTime, $endTime)) {
            throw ValidationException::withMessages([
                'attendance' => 'Presensi hanya dapat dilakukan pukul '.substr($startTime, 0, 5).' sampai '.substr($endTime, 0, 5).'.',
            ]);
        }

        $message = DB::transaction(function () use (
            $guru,
            $validated,
            $request,
            $startTime,
            $endTime,
            $workHoursStart,
            $workHoursEnd,
            $lateToleranceMinutes,
        ): string {
            $attendance = Attendance::query()
                ->where('guru_id', $guru->id)
                ->whereDate('tanggal', today())
                ->lockForUpdate()
                ->first();

            if ($attendance?->jam_keluar) {
                throw ValidationException::withMessages([
                    'attendance' => 'Presensi hari ini sudah lengkap.',
                ]);
            }

            if ($attendance && ! $attendance->jam_masuk) {
                throw ValidationException::withMessages([
                    'attendance' => 'Status presensi hari ini sudah dicatat oleh admin dan tidak dapat diubah dari portal guru.',
                ]);
            }

            $time = now()->format('H:i:s');

            if (! $this->isWithinAttendanceWindow($time, $startTime, $endTime)) {
                throw ValidationException::withMessages([
                    'attendance' => 'Batas waktu presensi telah berakhir.',
                ]);
            }

            // ── CHECK-IN ─────────────────────────────────────────────────────────
            if (! $attendance) {
                $photoPath = $this->savePhoto($validated['photo'], $guru->kode_guru);

                // Status dibiarkan default 'Alpa' — akan ditentukan saat check-out
                Attendance::create([
                    'guru_id'   => $guru->id,
                    'tanggal'   => today()->toDateString(),
                    'jam_masuk' => $time,
                    'lat_masuk' => $validated['latitude'],
                    'long_masuk'=> $validated['longitude'],
                    'foto_masuk'=> $photoPath,
                    // status sengaja tidak diisi di sini → default Alpa
                ]);

                return 'Presensi masuk berhasil dicatat pukul '.substr($time, 0, 5).'.';
            }

            // ── CHECK-OUT ────────────────────────────────────────────────────────
            // Deteksi pulang awal (checkout sebelum jam kerja resmi selesai)
            $isEarlyCheckout = Carbon::createFromFormat('H:i:s', $time)
                ->lessThan(Carbon::createFromFormat('H:i:s', $workHoursEnd));

            if ($isEarlyCheckout && empty(trim($validated['keterangan_pulang_awal'] ?? ''))) {
                throw ValidationException::withMessages([
                    'keterangan_pulang_awal' => 'Wajib mengisi alasan karena Anda pulang sebelum jam kerja selesai ('.substr($workHoursEnd, 0, 5).').',
                ]);
            }

            // Tentukan status final berdasarkan jam masuk vs jam kerja resmi
            $status             = $this->attendanceStatusForTime($attendance->jam_masuk, $workHoursStart, $lateToleranceMinutes);
            $keteranganTerlambat = $this->lateNote($status, $workHoursStart, $lateToleranceMinutes);

            // Simpan bukti pulang awal jika ada
            $buktiPath = null;
            if ($isEarlyCheckout && $request->hasFile('bukti_pulang_awal')) {
                $buktiPath = $request->file('bukti_pulang_awal')->store('bukti-pulang-awal', 'local');
            }

            $photoPath = $this->savePhoto($validated['photo'], $guru->kode_guru);

            $attendance->update([
                'jam_keluar'             => $time,
                'lat_keluar'             => $validated['latitude'],
                'long_keluar'            => $validated['longitude'],
                'foto_keluar'            => $photoPath,
                'status'                 => $status,
                'keterangan_terlambat'   => $keteranganTerlambat,
                'keterangan_pulang_awal' => $isEarlyCheckout ? ($validated['keterangan_pulang_awal'] ?? null) : null,
                'bukti_pulang_awal'      => $buktiPath,
            ]);

            $earlyNote = $isEarlyCheckout ? ' (pulang lebih awal dari '.substr($workHoursEnd, 0, 5).')' : '';

            return 'Presensi pulang berhasil. Status kehadiran: '.$status.$earlyNote.'.';
        });

        return redirect()->route('guru.attendance.create')->with('success', $message);
    }

    private function savePhoto(string $base64Data, string $teacherCode): string
    {
        [, $encodedImage] = explode(',', $base64Data, 2);
        $imageBinary = base64_decode($encodedImage, true);

        if ($imageBinary === false || (@getimagesizefromstring($imageBinary)['mime'] ?? null) !== 'image/jpeg') {
            throw ValidationException::withMessages(['photo' => 'Data foto JPEG tidak valid.']);
        }

        $fileName = 'absensi/'.$teacherCode.'_'.now()->format('Y-m-d_H-i-s_u').'.jpg';
        Storage::disk('local')->put($fileName, $imageBinary);

        return $fileName;
    }

    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $latDelta    = deg2rad($lat2 - $lat1);
        $lonDelta    = deg2rad($lon2 - $lon1);
        $a           = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Status ditentukan berdasarkan jam_masuk vs jam kerja resmi (work_start_time).
     * Dipanggil hanya saat check-out.
     */
    private function attendanceStatusForTime(string $jamMasuk, string $workHoursStart, int $lateToleranceMinutes): string
    {
        $actual    = Carbon::createFromFormat('H:i:s', $jamMasuk);
        $start     = Carbon::createFromFormat('H:i:s', $workHoursStart);
        $lateAfter = $start->copy()->addMinutes(max(0, $lateToleranceMinutes));

        return $actual->lessThanOrEqualTo($lateAfter) ? 'Hadir' : 'Terlambat';
    }

    private function lateNote(string $status, string $workHoursStart, int $lateToleranceMinutes): ?string
    {
        if ($status === 'Terlambat') {
            return 'Presensi masuk melewati toleransi '.$lateToleranceMinutes.' menit dari jam kerja resmi pukul '.$workHoursStart.'.';
        }

        return null;
    }

    private function isWithinAttendanceWindow(string $time, string $startTime, string $endTime): bool
    {
        $actual = Carbon::createFromFormat('H:i:s', $time);

        return $actual->greaterThanOrEqualTo(Carbon::createFromFormat('H:i:s', $startTime))
            && $actual->lessThanOrEqualTo(Carbon::createFromFormat('H:i:s', $endTime));
    }

    /**
     * @return list<int>
     */
    private function workDaysFromSetting(?string $value): array
    {
        $days = collect(explode(',', $value ?: '1,2,3,4,5,6'))
            ->map(fn (string $day): int => (int) trim($day))
            ->filter(fn (int $day): bool => $day >= 1 && $day <= 7)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $days === [] ? [1, 2, 3, 4, 5, 6] : $days;
    }

    /**
     * @param  list<int>  $workDays
     */
    private function workDayLabel(array $workDays): string
    {
        $labels = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        return collect($workDays)
            ->map(fn (int $day): string => $labels[$day] ?? (string) $day)
            ->implode(', ');
    }
}
