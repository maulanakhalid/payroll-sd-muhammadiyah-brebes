@extends('layouts.portal')
@section('title','Pengaturan Sistem')
@section('eyebrow','Konfigurasi')
@section('page-title','Pengaturan Sistem')
@section('content')
<div class="space-y-6">
    <section class="rounded-2xl bg-[#fff9eb] p-5 ring-1 ring-amber-200/70 sm:p-6"><div class="flex items-start gap-4"><span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#ffbe3f] text-[#17233c]"><x-guru.icon name="settings"/></span><div><h2 class="font-extrabold text-[#17233c]">Nilai operasional sekolah</h2><p class="mt-1 text-sm leading-6 text-slate-600">Perubahan di halaman ini langsung memengaruhi validasi presensi dan perhitungan payroll. Ya, angka kecil juga bisa mempunyai ambisi besar.</p></div></div></section>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($settings as $setting)
            <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3"><span class="grid size-10 place-items-center rounded-xl bg-slate-100 text-slate-500"><x-guru.icon name="settings" class="size-4"/></span><span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">{{ $setting->key }}</span></div>
                <h2 class="mt-5 font-extrabold text-[#17233c]">{{ $setting->display_name }}</h2>
                <p class="mt-2 flex-1 text-sm leading-6 text-slate-500">{{ $setting->description }}</p>
                <div class="mt-5 rounded-xl bg-slate-50 px-4 py-3"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $setting->value_label }}</p><p class="mt-1 break-all text-sm font-extrabold text-slate-800">{{ $setting->value }}</p></div>
                <a href="{{ route('admin.settings.edit',$setting) }}" class="mt-4 rounded-xl bg-[#17233c] px-4 py-2.5 text-center text-xs font-extrabold text-white">Ubah nilai</a>
            </article>
        @empty
            <p class="col-span-full py-16 text-center text-sm text-slate-400">Belum ada pengaturan sistem.</p>
        @endforelse
    </section>
    @if($settings->hasPages())<div>{{ $settings->links() }}</div>@endif
</div>
@endsection
