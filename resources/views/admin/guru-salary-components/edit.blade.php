@extends('layouts.portal')
@section('title','Edit Nominal Khusus')
@section('eyebrow','Konfigurasi Payroll')
@section('page-title','Edit Nominal Khusus')
@section('content')
<div class="mx-auto max-w-3xl"><a href="{{ route('admin.guru-salary-components.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-bold text-slate-500"><x-guru.icon name="arrow" class="size-4 rotate-180"/> Kembali</a><form action="{{ route('admin.guru-salary-components.update',$guruSalaryComponent) }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">@csrf @method('PUT')<div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#d98e00]">Pengaturan #{{ $guruSalaryComponent->id }}</p><h2 class="mt-2 text-xl font-extrabold text-[#17233c]">Perbarui nominal khusus</h2></div>@include('admin.guru-salary-components._form')<div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6"><a href="{{ route('admin.guru-salary-components.index') }}" class="flex h-12 items-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600">Batal</a><button class="h-12 rounded-xl bg-[#17233c] px-6 text-sm font-extrabold text-white">Simpan perubahan</button></div></form></div>
@endsection
