@extends('layouts.portal')
@section('title','Edit Pengaturan')
@section('eyebrow','Konfigurasi')
@section('page-title','Edit Pengaturan Sistem')
@section('content')
@php
    $timeSettings = ['attendance_start_time','attendance_end_time'];
    $inputType = in_array($setting->key, $timeSettings, true) ? 'time' : (in_array($setting->key,['school_latitude','school_longitude','attendance_radius_meters','late_penalty_per_incident','salary_payment_day','attendance_late_tolerance_minutes'],true) ? 'number' : 'text');
    $step = in_array($setting->key,['school_latitude','school_longitude'],true) ? '0.000001' : ($setting->key === 'late_penalty_per_incident' ? '0.01' : '1');
    $displayValue = in_array($setting->key, $timeSettings, true) ? substr($setting->value,0,5) : $setting->value;
@endphp
<div class="mx-auto max-w-2xl">
    <a href="{{ route('admin.settings.index') }}" class="mb-5 inline-flex items-center gap-1 text-sm font-bold text-slate-500"><x-guru.icon name="arrow" class="size-4 rotate-180"/> Kembali</a>
    <form action="{{ route('admin.settings.update',$setting) }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">@csrf @method('PUT')
        <div class="rounded-2xl bg-[#17233c] p-5 text-white"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#ffca64]">{{ $setting->key }}</p><h2 class="mt-2 text-xl font-extrabold">{{ $setting->display_name }}</h2><p class="mt-2 text-sm leading-6 text-slate-300">{{ $setting->description }}</p></div>
        <div class="mt-7"><label for="value" class="mb-2 block text-sm font-bold text-slate-700">{{ $setting->value_label }}</label><input id="value" name="value" type="{{ $inputType }}" @if($inputType==='number') step="{{ $step }}" @endif value="{{ old('value',$displayValue) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"><p class="mt-2 text-xs leading-5 text-slate-400">{{ $setting->value_helper }}</p>@error('value')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror</div>
        <div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6"><a href="{{ route('admin.settings.index') }}" class="flex h-12 items-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600">Batal</a><button class="h-12 rounded-xl bg-[#17233c] px-6 text-sm font-extrabold text-white">Simpan nilai</button></div>
    </form>
</div>
@endsection
