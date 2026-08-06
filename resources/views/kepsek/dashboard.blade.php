@extends('layouts.portal')

@section('title','Dashboard Kepala Sekolah')
@section('eyebrow',now()->translatedFormat('l, d F Y'))
@section('page-title','Ringkasan Persetujuan')

@section('content')
<div class="space-y-7">
    <section class="relative overflow-hidden rounded-[28px] bg-[#17233c] px-6 py-7 text-white shadow-xl shadow-slate-900/10 sm:px-8">
        <div class="absolute -right-12 -top-20 size-64 rounded-full border-[42px] border-white/[.04]"></div>
        <div class="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
            <div><span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[.16em] text-[#ffca64]">Ruang keputusan</span><h2 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">Selamat datang, {{ str(auth()->user()->name)->before(' ') }}.</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">Tinjau payroll yang diajukan administrator sebelum diterbitkan kepada guru.</p></div>
            <a href="{{ route('kepsek.payslips.index') }}" class="inline-flex w-fit items-center gap-2 rounded-xl bg-[#ffbe3f] px-5 py-3 text-sm font-extrabold text-[#17233c]"><x-guru.icon name="check-circle" class="size-4"/> Buka antrean</a>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-3">
        @foreach([
            ['label'=>'Menunggu persetujuan','value'=>$stats['waiting_payslips'],'tone'=>'bg-amber-50 text-amber-700'],
            ['label'=>'Disetujui bulan ini','value'=>$stats['approved_this_month'],'tone'=>'bg-emerald-50 text-emerald-700'],
            ['label'=>'Ditolak bulan ini','value'=>$stats['rejected_this_month'],'tone'=>'bg-red-50 text-red-700'],
        ] as $stat)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><span class="grid size-10 place-items-center rounded-xl {{ $stat['tone'] }}"><x-guru.icon name="check" class="size-4"/></span><p class="mt-5 text-3xl font-extrabold tracking-tight text-[#17233c]">{{ number_format($stat['value'],0,',','.') }}</p><p class="mt-1 text-xs font-bold uppercase tracking-[.12em] text-slate-400">{{ $stat['label'] }}</p></div>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-slate-400">Perlu tindakan</p><h2 class="mt-1 font-extrabold text-[#17233c]">Antrean persetujuan</h2></div><a href="{{ route('kepsek.payslips.index') }}" class="text-xs font-extrabold text-[#9b6500]">Lihat semua</a></header>
        <div class="divide-y divide-slate-100">
            @forelse($pendingPayslips as $payslip)
                <a href="{{ route('kepsek.payslips.show',$payslip) }}" class="group grid gap-4 px-5 py-5 transition hover:bg-slate-50 sm:grid-cols-[1.2fr_.8fr_auto] sm:items-center sm:px-6">
                    <div><p class="text-sm font-extrabold text-[#17233c]">{{ $payslip->guru->user->name }}</p><p class="mt-1 text-xs text-slate-400">{{ $payslip->guru->kode_guru }} · {{ \Carbon\Carbon::createFromDate($payslip->tahun,$payslip->bulan,1)->translatedFormat('F Y') }}</p></div>
                    <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Gaji bersih</p><p class="mt-1 text-sm font-extrabold text-slate-800">Rp {{ number_format((float)$payslip->total_gaji_bersih,0,',','.') }}</p></div>
                    <span class="inline-flex items-center gap-1 text-xs font-extrabold text-[#9b6500]">Tinjau <x-guru.icon name="arrow" class="size-4 transition group-hover:translate-x-1"/></span>
                </a>
            @empty
                <div class="px-6 py-16 text-center"><span class="mx-auto grid size-12 place-items-center rounded-full bg-emerald-50 text-emerald-600"><x-guru.icon name="check"/></span><p class="mt-4 text-sm font-bold text-slate-600">Tidak ada slip yang menunggu persetujuan.</p><p class="mt-1 text-xs text-slate-400">Antrean kosong. Sebuah kemewahan administratif.</p></div>
            @endforelse
        </div>
    </section>
</div>
@endsection
