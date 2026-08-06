@extends('layouts.portal')
@section('title', 'Profil')
@section('eyebrow', 'Akun')
@section('page-title', 'Profil Saya')

@section('content')
<div class="grid gap-6 xl:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-[#d98e00]">Informasi akun</p>
        <h2 class="mt-2 text-xl font-extrabold text-[#17233c]">Perbarui profil</h2>
        <form action="{{ route('profile.update') }}" method="POST" class="mt-6 space-y-5">
            @csrf
            @method('PATCH')
            <div>
                <label for="name" class="mb-2 block text-sm font-bold text-slate-700">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
            </div>
            <div>
                <label for="email" class="mb-2 block text-sm font-bold text-slate-700">Alamat email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
            </div>
            @if($user->guru)
                <div class="border-t border-slate-100 pt-5">
                    <p class="text-xs font-extrabold uppercase tracking-[.16em] text-[#d98e00]">Rekening pembayaran</p>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Isi rekening milik Anda sendiri untuk menerima pembayaran gaji.</p>
                </div>
                <div>
                    <label for="bank_name" class="mb-2 block text-sm font-bold text-slate-700">Nama bank</label>
                    <input id="bank_name" name="bank_name" value="{{ old('bank_name', $user->guru->bank_name) }}" maxlength="100" placeholder="Contoh: BRI" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
                    @error('bank_name')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bank_account_number" class="mb-2 block text-sm font-bold text-slate-700">Nomor rekening</label>
                    <input id="bank_account_number" name="bank_account_number" inputmode="numeric" value="{{ old('bank_account_number', $user->guru->bank_account_number) }}" maxlength="50" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
                    @error('bank_account_number')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bank_account_name" class="mb-2 block text-sm font-bold text-slate-700">Nama pemilik rekening</label>
                    <input id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $user->guru->bank_account_name) }}" maxlength="255" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
                    @error('bank_account_name')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>
            @endif
            <button class="rounded-xl bg-[#17233c] px-5 py-3 text-sm font-extrabold text-white hover:bg-[#223250]">Simpan profil</button>
        </form>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-[#d98e00]">Keamanan</p>
        <h2 class="mt-2 text-xl font-extrabold text-[#17233c]">Ganti kata sandi</h2>
        <form action="{{ route('profile.password') }}" method="POST" class="mt-6 space-y-5">
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="mb-2 block text-sm font-bold text-slate-700">Kata sandi saat ini</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-bold text-slate-700">Kata sandi baru</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
            </div>
            <div>
                <label for="password_confirmation" class="mb-2 block text-sm font-bold text-slate-700">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
            </div>
            <button class="rounded-xl bg-[#17233c] px-5 py-3 text-sm font-extrabold text-white hover:bg-[#223250]">Ganti kata sandi</button>
        </form>
    </section>
</div>
@endsection
