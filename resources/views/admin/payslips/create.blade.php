@extends('layouts.portal')
@section('title','Buat Slip Gaji')
@section('eyebrow','Payroll')
@section('page-title','Buat Slip Gaji Manual')
@section('content')
<div class="mx-auto max-w-4xl"><a href="{{ route('admin.payslips.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-bold text-slate-500"><x-guru.icon name="arrow" class="size-4 rotate-180"/> Kembali</a><form action="{{ route('admin.payslips.store') }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">@csrf<div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#d98e00]">Slip manual</p><h2 class="mt-2 text-xl font-extrabold text-[#17233c]">Ringkasan payroll guru</h2><p class="mt-2 text-sm text-slate-500">Slip disimpan sebagai draft dan belum terlihat oleh guru.</p></div>@include('admin.payslips._form')<div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6"><a href="{{ route('admin.payslips.index') }}" class="flex h-12 items-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600">Batal</a><button class="h-12 rounded-xl bg-[#17233c] px-6 text-sm font-extrabold text-white">Simpan sebagai draft</button></div></form></div>
@endsection
