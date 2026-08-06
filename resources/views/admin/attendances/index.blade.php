@extends('layouts.portal')

@section('title', 'Rekap Presensi')
@section('eyebrow', 'Kehadiran')
@section('page-title', 'Rekap Presensi')

@section('content')
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
            <form method="GET" class="grid flex-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(210px,1fr)_150px_155px_155px_auto]">
                <input name="q" value="{{ request('q') }}" placeholder="Cari guru atau kode…" class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                <select name="status" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua status</option>@foreach($statusOptions as $option)<option value="{{ $option }}" @selected(request('status') === $option)>{{ $option }}</option>@endforeach</select>
                <input name="date_from" type="date" value="{{ request('date_from') }}" title="Tanggal mulai" class="h-11 rounded-xl border border-slate-200 px-3 text-sm">
                <input name="date_to" type="date" value="{{ request('date_to') }}" title="Tanggal selesai" class="h-11 rounded-xl border border-slate-200 px-3 text-sm">
                <button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700">Terapkan</button>
            </form>
            <div class="flex gap-2">
                <a href="{{ route('admin.attendances.export', request()->query()) }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-sm font-extrabold text-emerald-700 hover:bg-emerald-100">Export Excel</a>
                <a href="{{ route('admin.attendances.create') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">+ Tambah presensi</a>
            </div>
        </div>
        @if(request()->hasAny(['q','status','date_from','date_to']))<a href="{{ route('admin.attendances.index') }}" class="mt-3 inline-block text-xs font-bold text-[#9b6500]">Bersihkan filter</a>@endif
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[980px] w-full text-left">
            <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-400"><tr><th class="px-6 py-3.5">Tanggal</th><th class="px-4 py-3.5">Guru</th><th class="px-4 py-3.5">Masuk</th><th class="px-4 py-3.5">Pulang</th><th class="px-4 py-3.5">Status</th><th class="px-4 py-3.5">Keterangan</th><th class="px-6 py-3.5 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($attendances as $attendance)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-4"><p class="text-sm font-extrabold text-[#17233c]">{{ $attendance->tanggal->translatedFormat('d M Y') }}</p><p class="mt-1 text-xs text-slate-400">{{ $attendance->tanggal->translatedFormat('l') }}</p></td>
                        <td class="px-4 py-4"><p class="text-sm font-bold text-slate-700">{{ $attendance->guru->user->name }}</p><p class="mt-1 text-xs text-slate-400">{{ $attendance->guru->kode_guru }}</p></td>
                        <td class="px-4 py-4 text-sm font-semibold text-slate-700">{{ $attendance->jam_masuk ? substr($attendance->jam_masuk,0,5) : '—' }}</td>
                        <td class="px-4 py-4 text-sm font-semibold text-slate-700">{{ $attendance->jam_keluar ? substr($attendance->jam_keluar,0,5) : '—' }}</td>
                        <td class="px-4 py-4"><span @class(['rounded-full px-2.5 py-1 text-xs font-extrabold','bg-emerald-50 text-emerald-700'=>$attendance->status==='Hadir','bg-amber-50 text-amber-700'=>$attendance->status==='Terlambat','bg-red-50 text-red-700'=>$attendance->status==='Alpa','bg-blue-50 text-blue-700'=>in_array($attendance->status,['Izin','Sakit','Cuti'],true)])>{{ $attendance->status }}</span></td>
                        <td class="px-4 py-4">
                            @if ($attendance->keterangan_pulang_awal)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-extrabold text-amber-700">⚠ Pulang awal</span>
                                <p class="mt-1 max-w-[180px] truncate text-xs text-slate-500" title="{{ $attendance->keterangan_pulang_awal }}">{{ $attendance->keterangan_pulang_awal }}</p>
                            @elseif ($attendance->keterangan_terlambat)
                                <p class="max-w-[180px] truncate text-xs text-slate-400" title="{{ $attendance->keterangan_terlambat }}">{{ $attendance->keterangan_terlambat }}</p>
                            @else
                                <span class="text-xs text-slate-300">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-4"><div class="flex justify-end gap-2"><a href="{{ route('admin.attendances.edit',$attendance) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">Edit</a><form action="{{ route('admin.attendances.destroy',$attendance) }}" method="POST" data-confirm="Hapus catatan presensi ini?" data-confirm-title="Hapus presensi" data-confirm-button="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-16 text-center text-sm text-slate-400">Tidak ada data presensi yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($attendances->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $attendances->links() }}</div>@endif
</section>
@endsection
