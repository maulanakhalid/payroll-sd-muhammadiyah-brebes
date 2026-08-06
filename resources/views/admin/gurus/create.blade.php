@extends('layouts.portal')

@section('title', 'Tambah Guru')
@section('eyebrow', 'Manajemen Pengguna')
@section('page-title', 'Tambah Akun Guru')

@section('content')
<div class="mx-auto max-w-4xl">
    <a href="{{ route('admin.gurus.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-[#17233c]"><x-guru.icon name="arrow" class="size-4 rotate-180" /> Kembali</a>
    <form action="{{ route('admin.gurus.store') }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @csrf
        <div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#d98e00]">Akun baru</p><h2 class="mt-2 text-xl font-extrabold text-[#17233c]">Identitas dan akses guru</h2><p class="mt-2 text-sm text-slate-500">Kata sandi sementara dibuat otomatis dan dikirim melalui email.</p></div>
        @include('admin.gurus._form')
        <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.gurus.index') }}" class="flex h-12 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600">Batal</a>
            <button class="h-12 rounded-xl bg-[#17233c] px-6 text-sm font-extrabold text-white">Buat dan kirim undangan</button>
        </div>
    </form>
</div>
@endsection
