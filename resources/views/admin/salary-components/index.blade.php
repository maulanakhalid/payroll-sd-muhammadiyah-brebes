@extends('layouts.portal')
@section('title','Komponen Gaji')
@section('eyebrow','Konfigurasi Payroll')
@section('page-title','Komponen Gaji')
@section('content')
@php($typeLabels=['TETAP'=>'Tetap','PER_HARI'=>'Per hari hadir','PER_JTM'=>'Per JTM','POTONGAN'=>'Potongan'])
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <form method="GET" class="grid flex-1 gap-3 sm:grid-cols-[minmax(240px,1fr)_190px_auto]"><input name="q" value="{{ request('q') }}" placeholder="Cari nama komponen…" class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"><select name="jenis" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua cara hitung</option>@foreach($jenisOptions as $option)<option value="{{ $option }}" @selected(request('jenis')===$option)>{{ $typeLabels[$option] ?? $option }}</option>@endforeach</select><button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700">Terapkan</button></form>
            <a href="{{ route('admin.salary-components.create') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">+ Tambah komponen</a>
        </div>
        @if(request()->hasAny(['q','jenis']))<a href="{{ route('admin.salary-components.index') }}" class="mt-3 inline-block text-xs font-bold text-[#9b6500]">Bersihkan filter</a>@endif
    </div>
    <div class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3 sm:p-6">
        @forelse($salaryComponents as $salaryComponent)
            <article class="rounded-2xl border border-slate-200 p-5 transition hover:border-amber-300">
                <div class="flex items-start justify-between gap-3"><span @class(['rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide','bg-red-50 text-red-700'=>$salaryComponent->jenis==='POTONGAN','bg-emerald-50 text-emerald-700'=>$salaryComponent->jenis!=='POTONGAN'])>{{ $typeLabels[$salaryComponent->jenis] ?? $salaryComponent->jenis }}</span><span class="text-xs text-slate-400">#{{ $salaryComponent->id }}</span></div>
                <h2 class="mt-4 font-extrabold text-[#17233c]">{{ $salaryComponent->nama_komponen }}</h2>
                <p class="mt-2 text-xl font-extrabold tracking-tight text-slate-800">Rp {{ number_format((float)$salaryComponent->default_nominal,0,',','.') }}</p>
                <div class="mt-5 flex gap-2 border-t border-slate-100 pt-4"><a href="{{ route('admin.salary-components.edit',$salaryComponent) }}" class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-center text-xs font-bold text-slate-600">Edit</a><form action="{{ route('admin.salary-components.destroy',$salaryComponent) }}" method="POST" class="flex-1" data-confirm="Nominal khusus guru yang terkait komponen ini juga dapat terhapus." data-confirm-title="Hapus komponen gaji?" data-confirm-button="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="w-full rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></form></div>
            </article>
        @empty
            <p class="col-span-full py-14 text-center text-sm text-slate-400">Belum ada komponen gaji yang sesuai.</p>
        @endforelse
    </div>
    @if($salaryComponents->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $salaryComponents->links() }}</div>@endif
</section>
@endsection
