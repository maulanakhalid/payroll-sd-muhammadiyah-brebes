@extends('layouts.portal')

@section('title', 'Data Rekening')
@section('eyebrow', 'Payroll')
@section('page-title', 'Data Rekening Guru')

@section('content')
<div class="space-y-6">
    <section class="rounded-2xl bg-[#fff9eb] p-5 ring-1 ring-amber-200/70 sm:p-6">
        <div class="flex items-start gap-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#ffbe3f] text-[#17233c]"><x-guru.icon name="wallet"/></span>
            <div>
                <h2 class="font-extrabold text-[#17233c]">Rekening pembayaran</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Data rekening diisi sendiri oleh guru melalui halaman Profil. Admin hanya dapat memantau kelengkapannya untuk proses pembayaran.</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5 sm:p-6">
            <form method="GET" class="grid gap-3 sm:grid-cols-[minmax(240px,1fr)_180px_auto]">
                <input name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, bank, rekening..." class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                <select name="filter" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm">
                    <option value="">Semua data</option>
                    <option value="complete" @selected(request('filter') === 'complete')>Sudah lengkap</option>
                    <option value="empty" @selected(request('filter') === 'empty')>Belum lengkap</option>
                </select>
                <button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700 hover:bg-slate-200">Terapkan</button>
                @if(request()->hasAny(['q','filter']))<a href="{{ route('admin.bank-accounts.index') }}" class="text-xs font-bold text-[#9b6500] sm:col-span-3">Bersihkan filter</a>@endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[960px] w-full text-left">
                <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-400">
                    <tr><th class="px-6 py-3.5">Guru</th><th class="px-4 py-3.5">Bank</th><th class="px-4 py-3.5">Nomor Rekening</th><th class="px-4 py-3.5">Pemilik</th><th class="px-6 py-3.5 text-right">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($gurus as $guru)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-slate-800">{{ $guru->user->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">{{ $guru->kode_guru }} &middot; {{ $guru->status_pegawai }}</p>
                            </td>
                            <td class="px-4 py-4 text-sm font-semibold text-slate-700">{{ $guru->bank_name ?: 'Belum diisi' }}</td>
                            <td class="px-4 py-4 text-sm text-slate-600">{{ $guru->bank_account_number ?: 'Belum diisi' }}</td>
                            <td class="px-4 py-4 text-sm text-slate-600">{{ $guru->bank_account_name ?: 'Belum diisi' }}</td>
                            <td class="px-6 py-4 text-right">
                                <span @class(['rounded-full px-3 py-1.5 text-xs font-extrabold', 'bg-emerald-50 text-emerald-700' => $guru->hasBankAccount(), 'bg-amber-50 text-amber-700' => ! $guru->hasBankAccount()])>{{ $guru->hasBankAccount() ? 'Lengkap' : 'Belum lengkap' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-16 text-center text-sm text-slate-400">Tidak ada data rekening yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($gurus->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $gurus->links() }}</div>@endif
    </section>
</div>
@endsection
