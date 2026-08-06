@extends('layouts.portal')

@section('title', 'Edit Guru')
@section('eyebrow', 'Manajemen Pengguna')
@section('page-title', 'Edit Akun Guru')

@section('content')
<div class="mx-auto max-w-4xl">
    <a href="{{ route('admin.gurus.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-[#17233c]"><x-guru.icon name="arrow" class="size-4 rotate-180" /> Kembali</a>
    <form action="{{ route('admin.gurus.update', $guru) }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @csrf @method('PUT')
        <div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#d98e00]">{{ $guru->kode_guru }}</p><h2 class="mt-2 text-xl font-extrabold text-[#17233c]">Perbarui identitas guru</h2><p class="mt-2 text-sm text-slate-500">Perubahan jabatan juga menyesuaikan hak akses portal akun.</p></div>
        @include('admin.gurus._form')
        <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.gurus.index') }}" class="flex h-12 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600">Batal</a>
            <button class="h-12 rounded-xl bg-[#17233c] px-6 text-sm font-extrabold text-white">Simpan perubahan</button>
        </div>
    </form>
</div>
@endsection
