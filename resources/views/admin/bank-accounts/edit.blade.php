@extends('layouts.portal')

@section('title', 'Edit Rekening')
@section('eyebrow', 'Payroll')
@section('page-title', 'Edit Data Rekening')

@section('content')
<div class="mx-auto max-w-3xl">
    <a href="{{ route('admin.bank-accounts.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-bold text-slate-500"><x-guru.icon name="arrow" class="size-4 rotate-180"/> Kembali</a>
    <form action="{{ route('admin.bank-accounts.update', $guru) }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @csrf
        @method('PUT')

        <div class="rounded-2xl bg-[#17233c] p-5 text-white">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-[#ffca64]">{{ $guru->kode_guru }}</p>
            <h2 class="mt-2 text-xl font-extrabold">{{ $guru->user->name }}</h2>
            <p class="mt-2 text-sm leading-6 text-slate-300">{{ $guru->user->email }} &middot; {{ $guru->status_pegawai }}</p>
        </div>

        <div class="mt-7 grid gap-5">
            <div>
                <label for="bank_name" class="mb-2 block text-sm font-bold text-slate-700">Nama bank</label>
                <input id="bank_name" name="bank_name" value="{{ old('bank_name', $guru->bank_name) }}" maxlength="100" placeholder="Contoh: BRI, BNI, Mandiri" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                @error('bank_name')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bank_account_number" class="mb-2 block text-sm font-bold text-slate-700">Nomor rekening</label>
                <input id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number', $guru->bank_account_number) }}" maxlength="50" placeholder="Nomor rekening tujuan transfer" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                @error('bank_account_number')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bank_account_name" class="mb-2 block text-sm font-bold text-slate-700">Nama pemilik rekening</label>
                <input id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $guru->bank_account_name) }}" maxlength="255" placeholder="Nama sesuai buku rekening" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                @error('bank_account_name')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6">
            <a href="{{ route('admin.bank-accounts.index') }}" class="flex h-12 items-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600">Batal</a>
            <button class="h-12 rounded-xl bg-[#17233c] px-6 text-sm font-extrabold text-white">Simpan rekening</button>
        </div>
    </form>
</div>
@endsection
