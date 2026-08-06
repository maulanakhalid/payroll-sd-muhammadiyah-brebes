@extends('layouts.portal')

@section('title', 'Kelola Guru')
@section('eyebrow', 'Manajemen Pengguna')
@section('page-title', 'Akun Guru')

@section('content')
<div class="space-y-6">
    <section class="grid gap-3 sm:grid-cols-3">
        @foreach ($statusPegawaiOptions as $option)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-2xl font-extrabold text-[#17233c]">{{ number_format((int) ($statusCounts[$option] ?? 0), 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-bold uppercase tracking-[.12em] text-slate-400">Guru {{ $option }}</p>
            </div>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <form method="GET" class="grid flex-1 gap-3 sm:grid-cols-[minmax(220px,1fr)_180px_200px_auto]">
                    <input name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau kode…" class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                    <select name="status_pegawai" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm">
                        <option value="">Semua status</option>
                        @foreach ($statusPegawaiOptions as $option)<option value="{{ $option }}" @selected(request('status_pegawai') === $option)>{{ $option }}</option>@endforeach
                    </select>
                    <select name="jabatan" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm">
                        <option value="">Semua jabatan</option>
                        @foreach ($jabatanOptions as $option)<option value="{{ $option }}" @selected(request('jabatan') === $option)>{{ $option }}</option>@endforeach
                    </select>
                    <button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700 hover:bg-slate-200">Terapkan</button>
                </form>
                <a href="{{ route('admin.gurus.create') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">+ Tambah guru</a>
            </div>
            @if (request()->hasAny(['q', 'status_pegawai', 'jabatan']))
                <a href="{{ route('admin.gurus.index') }}" class="mt-3 inline-block text-xs font-bold text-[#9b6500] hover:underline">Bersihkan filter</a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[960px] w-full text-left">
                <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-400">
                    <tr><th class="px-6 py-3.5">Guru</th><th class="px-4 py-3.5">Status</th><th class="px-4 py-3.5">Jabatan</th><th class="px-4 py-3.5">Undangan</th><th class="px-6 py-3.5 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($gurus as $guru)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#fff5d9] text-xs font-extrabold text-[#9b6500]">{{ str($guru->user->name)->substr(0, 2)->upper() }}</span>
                                    <div><p class="text-sm font-bold text-slate-800">{{ $guru->user->name }}</p><p class="mt-0.5 text-xs text-slate-400">{{ $guru->kode_guru }} · {{ $guru->user->email }}</p></div>
                                </div>
                            </td>
                            <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $guru->status_pegawai }}</span></td>
                            <td class="px-4 py-4 text-sm text-slate-600">{{ $guru->jabatan }}</td>
                            <td class="px-4 py-4 text-xs text-slate-500">{{ $guru->invited_at?->translatedFormat('d M Y, H:i') ?? 'Belum dikirim' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.gurus.edit', $guru) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:border-amber-300 hover:text-amber-700">Edit</a>
                                    <form action="{{ route('admin.gurus.invite', $guru) }}" method="POST" data-confirm="Kata sandi sementara baru akan dikirim ke email guru ini." data-confirm-title="Undang ulang guru?" data-confirm-button="Ya, kirim">@csrf<button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:border-blue-300 hover:text-blue-700">Undang ulang</button></form>
                                    <form action="{{ route('admin.gurus.destroy', $guru) }}" method="POST" data-confirm="Akun guru beserta seluruh data terkait akan dihapus. Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus akun guru?" data-confirm-button="Ya, hapus permanen" data-confirm-danger="true">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600 hover:bg-red-50">Hapus</button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-16 text-center text-sm text-slate-400">Tidak ada guru yang sesuai dengan pencarian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($gurus->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $gurus->links() }}</div>@endif
    </section>
</div>
@endsection
