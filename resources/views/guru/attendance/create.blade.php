@extends('layouts.portal')
@section('title', 'Presensi')
@section('eyebrow', 'Kehadiran')
@section('page-title', 'Presensi Harian')

@section('content')
<div class="grid gap-6 xl:grid-cols-[1.2fr_.8fr]">
    <section class="overflow-hidden rounded-[28px] bg-[#17233c] shadow-xl shadow-slate-900/10">
        <div class="border-b border-white/10 px-5 py-5 text-white sm:px-7">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-[#ffca64]">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h2 class="mt-1 text-xl font-extrabold">
                @if ($todayAttendance?->jam_keluar) Presensi telah lengkap
                @elseif ($todayAttendance) Presensi pulang
                @else Presensi masuk
                @endif
            </h2>
        </div>

        @if ($todayAttendance?->jam_keluar)
            <div class="grid min-h-96 place-items-center px-6 py-14 text-center text-white">
                <div>
                    <span class="mx-auto grid size-20 place-items-center rounded-full bg-emerald-400/15 text-emerald-300 ring-1 ring-emerald-400/30"><x-guru.icon name="check" class="size-10" /></span>
                    <h3 class="mt-6 text-2xl font-extrabold">Selesai untuk hari ini</h3>
                    <p class="mt-2 text-sm text-slate-300">Masuk {{ substr($todayAttendance->jam_masuk, 0, 5) }} &middot; Pulang {{ substr($todayAttendance->jam_keluar, 0, 5) }}</p>
                </div>
            </div>
        @elseif (! $attendanceWindowOpen)
            <div class="grid min-h-96 place-items-center px-6 py-14 text-center text-white">
                <div>
                    <span class="mx-auto grid size-20 place-items-center rounded-full bg-amber-400/15 text-amber-300 ring-1 ring-amber-400/30"><x-guru.icon name="clock" class="size-10" /></span>
                    <h3 class="mt-6 text-2xl font-extrabold">Presensi sedang ditutup</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-300">Presensi hanya dapat dikirim pada hari kerja antara pukul {{ substr($workStartTime, 0, 5) }} sampai {{ substr($workEndTime, 0, 5) }}.</p>
                </div>
            </div>
        @else
            <form id="attendance-form" action="{{ route('guru.attendance.store') }}" method="POST" enctype="multipart/form-data" class="p-4 sm:p-6"
                  data-face-descriptor="{{ json_encode($faceDescriptor) }}"
                  data-face-threshold="{{ $faceThreshold }}"
                  data-work-hours-end="{{ substr($workHoursEnd, 0, 5) }}">
                @csrf
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                <input type="hidden" name="photo" id="photo">
                <input type="hidden" name="face_descriptor" id="face_descriptor">

                <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-black">
                    <video id="camera" class="size-full object-cover [transform:scaleX(-1)]" autoplay muted playsinline></video>
                    <canvas id="canvas" class="hidden"></canvas>
                    <img id="preview" class="hidden size-full object-cover [transform:scaleX(-1)]" alt="Pratinjau selfie">
                    <div id="camera-placeholder" class="absolute inset-0 grid place-items-center bg-[#10192c] text-center text-slate-400">
                        <div><x-guru.icon name="camera" class="mx-auto size-10" /><p class="mt-3 text-sm font-semibold">Menyiapkan kamera...</p></div>
                    </div>
                    <div class="absolute inset-x-0 bottom-0 flex flex-wrap gap-2 bg-gradient-to-t from-black/70 to-transparent px-4 pb-4 pt-12">
                        <div id="location-status" class="inline-flex items-center gap-2 rounded-full bg-black/40 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur">
                            <span class="size-2 animate-pulse rounded-full bg-amber-400"></span> Mencari lokasi...
                        </div>
                        <div id="liveness-status" class="inline-flex items-center gap-2 rounded-full bg-black/40 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur">
                            <span class="size-2 animate-pulse rounded-full bg-amber-400"></span> Menyiapkan verifikasi kedipan...
                        </div>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-[1fr_auto] gap-3">
                    <button type="button" id="capture-button" disabled class="h-12 rounded-xl bg-[#ffbe3f] px-5 text-sm font-extrabold text-[#17233c] transition enabled:hover:bg-[#ffca64] disabled:cursor-not-allowed disabled:opacity-40">
                        Ambil foto
                    </button>
                    <button type="button" id="retake-button" class="hidden h-12 rounded-xl border border-white/20 px-5 text-sm font-bold text-white hover:bg-white/10">Ulangi</button>
                    <button type="submit" id="submit-button" disabled class="hidden h-12 rounded-xl bg-emerald-500 px-6 text-sm font-extrabold text-white enabled:hover:bg-emerald-400 disabled:opacity-40">
                        Kirim presensi
                    </button>
                </div>
                <p id="device-error" class="mt-3 hidden rounded-xl bg-red-400/10 px-3 py-2 text-xs font-semibold text-red-300"></p>

                {{-- Form pulang lebih awal — hanya muncul saat checkout & jam < work_end_time --}}
                @if ($todayAttendance && ! $todayAttendance->jam_keluar)
                    <div id="early-checkout-section" class="mt-5 hidden rounded-2xl border border-amber-400/30 bg-amber-400/10 p-4">
                        <p class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-amber-300">
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                            Pulang Lebih Awal dari Jam Kerja
                        </p>
                        <p class="mt-1 text-xs text-amber-200/70">Anda pulang sebelum jam kerja selesai pukul {{ substr($workHoursEnd, 0, 5) }}. Wajib mengisi alasan di bawah ini.</p>
                        <div class="mt-4 space-y-3">
                            <div>
                                <label for="keterangan_pulang_awal" class="mb-1.5 block text-xs font-bold text-amber-200">Alasan pulang lebih awal <span class="text-red-400">*</span></label>
                                <textarea id="keterangan_pulang_awal" name="keterangan_pulang_awal" rows="3" maxlength="2000"
                                    placeholder="Jelaskan alasan Anda pulang sebelum jam kerja selesai..."
                                    class="w-full rounded-xl border border-amber-400/30 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-white/40 outline-none focus:border-amber-400 focus:ring-2 focus:ring-amber-400/20">{{ old('keterangan_pulang_awal') }}</textarea>
                                @error('keterangan_pulang_awal')<p class="mt-1 text-xs font-semibold text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="bukti_pulang_awal" class="mb-1.5 block text-xs font-bold text-amber-200">Upload bukti <span class="text-white/40">(opsional — foto/dokumen, maks 5 MB)</span></label>
                                <input id="bukti_pulang_awal" name="bukti_pulang_awal" type="file"
                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                    class="block w-full rounded-xl border border-amber-400/30 bg-white/10 px-4 py-3 text-xs text-white/80 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-400/20 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-amber-200">
                                @error('bukti_pulang_awal')<p class="mt-1 text-xs font-semibold text-red-400">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                @endif
            </form>
        @endif
    </section>

    <aside class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-slate-400">Status hari ini</p>
            @if ($todayAttendance)
                <div class="mt-5 flex items-center justify-between">
                    <div><p class="text-sm font-semibold text-slate-500">Jam masuk</p><p class="mt-1 text-2xl font-extrabold text-[#17233c]">{{ substr($todayAttendance->jam_masuk, 0, 5) }}</p></div>
                    {{-- Status hanya ditampilkan setelah absen pulang --}}
                    @if ($todayAttendance->jam_keluar)
                        <span @class([
                            'rounded-full px-3 py-1.5 text-xs font-extrabold',
                            'bg-emerald-50 text-emerald-700' => $todayAttendance->status === 'Hadir',
                            'bg-amber-50 text-amber-700'    => $todayAttendance->status === 'Terlambat',
                            'bg-red-50 text-red-700'        => $todayAttendance->status === 'Alpa',
                        ])>{{ $todayAttendance->status }}</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-extrabold text-slate-400">Belum pulang</span>
                    @endif
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3">
                    <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pulang</p><p class="mt-1 text-sm font-extrabold text-[#17233c]">{{ $todayAttendance->jam_keluar ? substr($todayAttendance->jam_keluar, 0, 5) : 'Belum' }}</p></div>
                    <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jam kerja selesai</p><p class="mt-1 text-sm font-extrabold text-[#17233c]">{{ substr($workHoursEnd, 0, 5) }}</p></div>
                </div>
            @else
                <p class="mt-4 text-sm leading-6 text-slate-500">Belum ada presensi yang tercatat hari ini.</p>
            @endif
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <span class="grid size-10 place-items-center rounded-xl bg-amber-50 text-amber-600"><x-guru.icon name="clock" /></span>
            <h3 class="mt-4 font-extrabold text-[#17233c]">Jam kerja</h3>
            <p class="mt-2 text-sm leading-6 text-slate-500">Hari kerja {{ $workDayLabel }}. Jam kerja resmi pukul {{ substr($workHoursStart, 0, 5) }} sampai {{ substr($workHoursEnd, 0, 5) }}. Presensi masuk dibuka pukul {{ substr($workStartTime, 0, 5) }}. Keterlambatan dihitung dari jam masuk kerja resmi ditambah toleransi {{ $lateToleranceMinutes }} menit.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-600"><x-guru.icon name="pin" /></span>
            <h3 class="mt-4 font-extrabold text-[#17233c]">Ketentuan lokasi</h3>
            <p class="mt-2 text-sm leading-6 text-slate-500">Presensi hanya dapat dikirim dalam radius {{ number_format($maxRadius, 0, ',', '.') }} meter dari titik sekolah. Pastikan izin lokasi dan kamera aktif.</p>
        </div>
        <a href="{{ route('guru.attendance.index') }}" class="flex items-center justify-between rounded-2xl bg-[#fff9eb] p-5 text-sm font-extrabold text-[#8b5b00] ring-1 ring-amber-200">
            Lihat riwayat presensi <x-guru.icon name="arrow" />
        </a>
    </aside>
</div>
@endsection

@push('scripts')
@if (! $todayAttendance?->jam_keluar && $attendanceWindowOpen)
    @vite(['resources/js/attendance.js'])
    <script>
        // Deteksi pulang awal — tampilkan form keterangan jika jam sekarang < work_end_time
        (function () {
            const isCheckout   = {{ $todayAttendance && ! $todayAttendance->jam_keluar ? 'true' : 'false' }};
            const workHoursEnd = '{{ substr($workHoursEnd, 0, 5) }}'; // "HH:MM"
            const section      = document.getElementById('early-checkout-section');

            if (!isCheckout || !section) return;

            function checkEarlyCheckout() {
                const now  = new Date();
                const hhmm = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
                if (hhmm < workHoursEnd) {
                    section.classList.remove('hidden');
                } else {
                    section.classList.add('hidden');
                }
            }

            checkEarlyCheckout();
            setInterval(checkEarlyCheckout, 30000); // re-check every 30 seconds
        })();
    </script>
@endif
@endpush
