@extends('layouts.portal')

@section('title', 'Jadwal Mengajar')
@section('eyebrow', 'Akademik')
@section('page-title', 'Jadwal Mengajar')

@section('content')
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <form method="GET" class="grid flex-1 gap-3 sm:grid-cols-[minmax(240px,1fr)_180px_auto]">
                <input name="q" value="{{ request('q') }}" placeholder="Cari guru, mapel, atau kelas…" class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                <select name="hari" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm">
                    <option value="">Semua hari</option>
                    @foreach ($hariOptions as $option)<option value="{{ $option }}" @selected(request('hari') === $option)>{{ $option }}</option>@endforeach
                </select>
                <button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700 hover:bg-slate-200">Terapkan</button>
            </form>
            <a href="{{ route('admin.schedules.create') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">+ Tambah jadwal</a>
        </div>
        @if (request()->hasAny(['q', 'hari']))<a href="{{ route('admin.schedules.index') }}" class="mt-3 inline-block text-xs font-bold text-[#9b6500] hover:underline">Bersihkan filter</a>@endif
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[900px] w-full text-left">
            <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-400"><tr><th class="px-6 py-3.5">Hari & waktu</th><th class="px-4 py-3.5">Guru</th><th class="px-4 py-3.5">Mata pelajaran</th><th class="px-4 py-3.5">Kelas</th><th class="px-4 py-3.5">JTM</th><th class="px-6 py-3.5 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($schedules as $schedule)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-4"><p class="text-sm font-extrabold text-[#17233c]">{{ $schedule->hari }}</p><p class="mt-1 text-xs text-slate-400">{{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }}</p></td>
                        <td class="px-4 py-4"><p class="text-sm font-bold text-slate-700">{{ $schedule->guru->user->name }}</p><p class="mt-1 text-xs text-slate-400">{{ $schedule->guru->kode_guru }}</p></td>
                        <td class="px-4 py-4 text-sm font-semibold text-slate-700">{{ $schedule->mata_pelajaran }}</td>
                        <td class="px-4 py-4 text-sm text-slate-600">{{ $schedule->kelas }}</td>
                        <td class="px-4 py-4"><span class="rounded-lg bg-[#fff5d9] px-2.5 py-1 text-xs font-extrabold text-[#9b6500]">{{ $schedule->jtm }}</span></td>
                        <td class="px-6 py-4"><div class="flex justify-end gap-2"><a href="{{ route('admin.schedules.edit', $schedule) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">Edit</a><form action="{{ route('admin.schedules.destroy', $schedule) }}" method="POST" data-confirm="Jadwal mengajar ini akan dihapus." data-confirm-title="Hapus jadwal?" data-confirm-button="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-16 text-center text-sm text-slate-400">Belum ada jadwal yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($schedules->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $schedules->links() }}</div>@endif
</section>
@endsection
