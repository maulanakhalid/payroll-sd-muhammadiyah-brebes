@extends('layouts.portal')
@section('title', 'Buat Pengajuan Izin')
@section('eyebrow', 'Kehadiran')
@section('page-title', 'Buat Pengajuan')

@section('content')
<div class="mx-auto max-w-3xl">
    <a href="{{ route('guru.leaves.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-[#17233c]"><x-guru.icon name="arrow" class="size-4 rotate-180" /> Kembali</a>
    <form action="{{ route('guru.leaves.store') }}" method="POST" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @csrf
        <div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#d98e00]">Formulir</p><h2 class="mt-2 text-xl font-extrabold text-[#17233c]">Detail pengajuan izin</h2><p class="mt-2 text-sm text-slate-500">Lengkapi data berikut untuk dikirim kepada pihak yang menyetujui.</p></div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="jenis" class="mb-2 block text-sm font-bold text-slate-700">Jenis pengajuan</label>
                <select id="jenis" name="jenis" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                    @foreach (['Izin', 'Sakit', 'Cuti'] as $type)<option value="{{ $type }}" @selected(old('jenis') === $type)>{{ $type }}</option>@endforeach
                </select>
            </div>
            <div><label for="tanggal_mulai" class="mb-2 block text-sm font-bold text-slate-700">Tanggal mulai</label><input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', now()->toDateString()) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"></div>
            <div><label for="tanggal_selesai" class="mb-2 block text-sm font-bold text-slate-700">Tanggal selesai</label><input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', now()->toDateString()) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"></div>
            <div class="sm:col-span-2"><label for="alasan" class="mb-2 block text-sm font-bold text-slate-700">Alasan</label><textarea id="alasan" name="alasan" rows="5" required maxlength="2000" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100" placeholder="Jelaskan alasan pengajuan secara singkat dan jelas.">{{ old('alasan') }}</textarea></div>
            <div class="sm:col-span-2"><label for="lampiran" class="mb-2 block text-sm font-bold text-slate-700">Lampiran <span class="font-medium text-slate-400">(opsional)</span></label><input id="lampiran" name="lampiran" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-slate-200 text-sm text-slate-500 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:text-xs file:font-bold file:text-slate-700"><p class="mt-2 text-xs text-slate-400">PDF, JPG, atau PNG. Maksimal 2 MB.</p></div>
        </div>
        <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end"><a href="{{ route('guru.leaves.index') }}" class="flex h-12 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600">Batal</a><button class="h-12 rounded-xl bg-[#17233c] px-6 text-sm font-extrabold text-white">Kirim pengajuan</button></div>
    </form>
</div>
@endsection
