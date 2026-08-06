@extends('layouts.portal')
@section('title','Persetujuan Gaji')
@section('eyebrow','Payroll')
@section('page-title','Persetujuan Gaji')
@section('content')
@php
    $labels=['WAITING_APPROVAL'=>'Menunggu persetujuan','APPROVED'=>'Disetujui','REJECTED'=>'Ditolak','PAID'=>'Dibayar'];
    $tones=['WAITING_APPROVAL'=>'bg-amber-50 text-amber-700','APPROVED'=>'bg-emerald-50 text-emerald-700','REJECTED'=>'bg-red-50 text-red-700','PAID'=>'bg-blue-50 text-blue-700'];
    $months=[1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
@endphp
<div class="space-y-6">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5 sm:p-6">
            <form method="GET" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1fr)_210px_150px_130px_auto]">
                <input name="q" value="{{ request('q') }}" placeholder="Cari guru atau kode..." class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                <select name="status" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="all" @selected($selectedStatus==='all')>Semua status</option>@foreach($statusOptions as $option)<option value="{{ $option }}" @selected($selectedStatus===$option)>{{ $labels[$option] ?? $option }}</option>@endforeach</select>
                <select name="bulan" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua bulan</option>@foreach($months as $number=>$label)<option value="{{ $number }}" @selected((string)request('bulan')===(string)$number)>{{ $label }}</option>@endforeach</select>
                <input name="tahun" type="number" min="2000" max="2100" value="{{ request('tahun') }}" placeholder="Tahun" class="h-11 rounded-xl border border-slate-200 px-3 text-sm">
                <button class="h-11 rounded-xl bg-[#17233c] px-4 text-xs font-extrabold text-white">Terapkan</button>
            </form>
            @if(request()->hasAny(['q','status','bulan','tahun']))<a href="{{ route('kepsek.payslips.index') }}" class="mt-3 inline-block text-xs font-bold text-[#9b6500]">Kembali ke antrean aktif</a>@endif
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($payslips as $payslip)
                @php($isOwnPayslip = auth()->user()->guru && (int) auth()->user()->guru->id === (int) $payslip->guru_id)
                <a href="{{ route('kepsek.payslips.show',$payslip) }}" class="group grid gap-4 px-5 py-5 transition hover:bg-slate-50 lg:grid-cols-[1.2fr_.7fr_.7fr_auto] lg:items-center sm:px-6">
                    <div><div class="flex flex-wrap items-center gap-2"><p class="text-sm font-extrabold text-[#17233c]">{{ $payslip->guru->user->name }}</p><span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $tones[$payslip->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $labels[$payslip->status] ?? $payslip->status }}</span>@if($isOwnPayslip)<span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-extrabold text-amber-800">Milik sendiri</span>@endif</div><p class="mt-1 text-xs text-slate-400">{{ $payslip->guru->kode_guru }} &middot; Slip #{{ $payslip->id }}</p></div>
                    <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Periode</p><p class="mt-1 text-sm font-bold text-slate-700">{{ $months[$payslip->bulan] ?? $payslip->bulan }} {{ $payslip->tahun }}</p></div>
                    <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Gaji bersih</p><p class="mt-1 text-sm font-extrabold text-[#17233c]">Rp {{ number_format((float)$payslip->total_gaji_bersih,0,',','.') }}</p></div>
                    <span class="inline-flex items-center gap-1 text-xs font-extrabold text-[#9b6500]">Tinjau <x-guru.icon name="arrow" class="size-4 transition group-hover:translate-x-1"/></span>
                </a>
            @empty
                <p class="px-6 py-16 text-center text-sm text-slate-400">Tidak ada slip gaji yang sesuai dengan filter.</p>
            @endforelse
        </div>
        @if($payslips->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $payslips->links() }}</div>@endif
    </section>
</div>
@endsection
