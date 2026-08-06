@extends('layouts.portal')
@section('title', 'Beranda')
@section('eyebrow', now()->translatedFormat('l, d F Y'))
@section('page-title', 'Halo, '.str(auth()->user()->name)->before(' '))

@section('content')
<section class="grid gap-6 xl:grid-cols-[1.45fr_.55fr]">
    <div class="relative overflow-hidden rounded-[28px] bg-[#17233c] p-6 text-white shadow-xl shadow-slate-900/10 sm:p-8">
        <div class="absolute -right-10 -top-16 size-64 rounded-full border-[40px] border-white/[.04]"></div>
        <div class="absolute bottom-0 right-32 size-24 rounded-full bg-[#ffbe3f]/10 blur-2xl"></div>
        <div class="relative max-w-xl">
            <span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[.16em] text-[#ffca64]">Ringkasan hari ini</span>
            <h2 class="mt-5 text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">
                @if ($todayAttendance?->jam_keluar)
                    Presensi hari ini sudah lengkap.
                @elseif ($todayAttendance)
                    Jangan lupa presensi pulang nanti.
                @else
                    Siap memulai kegiatan hari ini?
                @endif
            </h2>
            <p class="mt-3 max-w-lg text-sm leading-6 text-slate-300">
                @if ($todayAttendance)
                    Tercatat masuk pukul {{ substr($todayAttendance->jam_masuk, 0, 5) }} dengan status {{ strtolower($todayAttendance->status) }}.
                @else
                    Ambil foto dan pastikan lokasi Anda berada di lingkungan sekolah.
                @endif
            </p>
            <a href="{{ route('guru.attendance.create') }}" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#ffbe3f] px-5 py-3 text-sm font-extrabold text-[#17233c] transition hover:bg-[#ffca64]">
                <x-guru.icon name="camera" /> {{ $todayAttendance ? ($todayAttendance->jam_keluar ? 'Lihat presensi' : 'Presensi pulang') : 'Presensi sekarang' }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-1">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="grid size-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-guru.icon name="check" /></span>
                <span class="text-[10px] font-bold uppercase tracking-[.14em] text-slate-400">Bulan ini</span>
            </div>
            <p class="mt-5 text-3xl font-extrabold tracking-tight text-[#17233c]">{{ $attendanceCount }}</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">Hari kehadiran</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="grid size-10 place-items-center rounded-xl bg-amber-50 text-amber-600"><x-guru.icon name="file" /></span>
                <span class="text-[10px] font-bold uppercase tracking-[.14em] text-slate-400">Aktif</span>
            </div>
            <p class="mt-5 text-3xl font-extrabold tracking-tight text-[#17233c]">{{ $pendingLeaveCount }}</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">Izin menunggu</p>
        </div>
    </div>
</section>

<section class="mt-7 grid gap-6 xl:grid-cols-[1.35fr_.65fr]">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6">
            <div><p class="text-xs font-bold uppercase tracking-[.14em] text-slate-400">Agenda</p><h2 class="mt-1 font-extrabold text-[#17233c]">Jadwal hari ini</h2></div>
            <a href="{{ route('guru.schedules.index') }}" class="text-xs font-bold text-[#b97800] hover:underline">Semua jadwal</a>
        </div>
        <div class="p-3 sm:p-4">
            @forelse ($todaySchedules as $schedule)
                <div class="flex gap-4 rounded-xl px-3 py-3.5 hover:bg-slate-50">
                    <div class="w-20 shrink-0 border-r border-slate-200 pr-4 text-right">
                        <p class="text-sm font-extrabold text-[#17233c]">{{ substr($schedule->jam_mulai, 0, 5) }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ substr($schedule->jam_selesai, 0, 5) }}</p>
                    </div>
                    <div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{ $schedule->mata_pelajaran }}</p><p class="mt-1 text-xs text-slate-500">Kelas {{ $schedule->kelas }} · {{ $schedule->jtm }} JTM</p></div>
                </div>
            @empty
                <div class="px-4 py-10 text-center"><p class="text-sm font-bold text-slate-600">Tidak ada jadwal mengajar hari ini.</p><p class="mt-1 text-xs text-slate-400">Nikmati jedanya. Sistem tidak akan menambahkan rapat dadakan.</p></div>
            @endforelse
        </div>
    </div>

    <div class="rounded-2xl bg-[#fff9eb] p-6 ring-1 ring-amber-200/70">
        <span class="grid size-11 place-items-center rounded-xl bg-[#ffbe3f] text-[#17233c]"><x-guru.icon name="file" /></span>
        <h2 class="mt-5 text-lg font-extrabold text-[#17233c]">Perlu mengajukan izin?</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">Kirim pengajuan izin, sakit, atau cuti langsung dari portal.</p>
        <a href="{{ route('guru.leaves.create') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-extrabold text-[#9b6500]">Buat pengajuan <x-guru.icon name="arrow" class="size-4" /></a>
    </div>
</section>
@endsection
