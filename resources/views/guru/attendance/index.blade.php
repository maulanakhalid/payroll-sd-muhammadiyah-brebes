@extends('layouts.portal')
@section('title', 'Riwayat Presensi')
@section('eyebrow', 'Kehadiran')
@section('page-title', 'Riwayat Presensi')

@section('content')
<div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6">
        <div><h2 class="font-extrabold text-[#17233c]">Catatan kehadiran</h2><p class="mt-1 text-xs text-slate-400">Menampilkan presensi terbaru Anda.</p></div>
        <a href="{{ route('guru.attendance.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#17233c] px-4 py-2.5 text-xs font-extrabold text-white"><x-guru.icon name="camera" class="size-4" /> Presensi</a>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse ($attendances as $attendance)
            <div class="grid gap-4 px-5 py-4 sm:grid-cols-[1.2fr_.8fr_.8fr_1fr] sm:items-center sm:px-6">
                <div>
                    <p class="text-sm font-extrabold text-[#17233c]">{{ $attendance->tanggal->translatedFormat('d F Y') }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $attendance->tanggal->translatedFormat('l') }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Masuk</p>
                    <p class="mt-1 text-sm font-bold">{{ $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : '—' }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pulang</p>
                    <p class="mt-1 text-sm font-bold">{{ $attendance->jam_keluar ? substr($attendance->jam_keluar, 0, 5) : '—' }}</p>
                </div>
                <div class="sm:text-right">
                    @if ($attendance->jam_keluar)
                        {{-- Status hanya ditampilkan setelah absen pulang --}}
                        <span @class([
                            'inline-flex rounded-full px-3 py-1.5 text-xs font-extrabold',
                            'bg-emerald-50 text-emerald-700' => $attendance->status === 'Hadir',
                            'bg-amber-50 text-amber-700'    => $attendance->status === 'Terlambat',
                            'bg-blue-50 text-blue-700'      => in_array($attendance->status, ['Izin', 'Sakit', 'Cuti']),
                            'bg-red-50 text-red-700'        => $attendance->status === 'Alpa',
                        ])>{{ $attendance->status }}</span>
                    @elseif ($attendance->jam_masuk)
                        {{-- Sudah masuk tapi belum pulang --}}
                        <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-xs font-extrabold text-slate-400">Belum pulang</span>
                    @else
                        {{-- Dicatat admin tanpa jam masuk --}}
                        <span @class([
                            'inline-flex rounded-full px-3 py-1.5 text-xs font-extrabold',
                            'bg-blue-50 text-blue-700'  => in_array($attendance->status, ['Izin', 'Sakit', 'Cuti']),
                            'bg-red-50 text-red-700'    => $attendance->status === 'Alpa',
                        ])>{{ $attendance->status }}</span>
                    @endif
                    @if ($attendance->keterangan_pulang_awal)
                        <p class="mt-1 text-[10px] text-amber-600">⚠ Pulang lebih awal</p>
                    @endif
                </div>
            </div>
        @empty
            <div class="px-6 py-16 text-center"><x-guru.icon name="clock" class="mx-auto size-10 text-slate-300" /><p class="mt-4 text-sm font-bold text-slate-600">Belum ada riwayat presensi.</p></div>
        @endforelse
    </div>
    @if ($attendances->hasPages()) <div class="border-t border-slate-100 px-5 py-4">{{ $attendances->links() }}</div> @endif
</div>
@endsection
