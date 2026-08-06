@extends('layouts.portal')
@section('title','Detail Slip Gaji')
@section('eyebrow','Payroll')
@section('page-title','Detail Slip Gaji')
@section('content')
@php
    $labels=['DRAFT'=>'Draft','WAITING_APPROVAL'=>'Menunggu persetujuan','APPROVED'=>'Disetujui','REJECTED'=>'Ditolak','PAID'=>'Dibayar'];
    $tones=['DRAFT'=>'bg-slate-100 text-slate-700','WAITING_APPROVAL'=>'bg-amber-50 text-amber-700','APPROVED'=>'bg-emerald-50 text-emerald-700','REJECTED'=>'bg-red-50 text-red-700','PAID'=>'bg-blue-50 text-blue-700'];
    $canEdit=in_array($payslip->status,['DRAFT','REJECTED'],true);
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('admin.payslips.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-slate-500"><x-guru.icon name="arrow" class="size-4 rotate-180"/> Kembali</a>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-col justify-between gap-4 bg-[#17233c] px-5 py-6 text-white sm:flex-row sm:items-end sm:px-8">
            <div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#ffca64]">Slip #{{ $payslip->id }}</p><h2 class="mt-2 text-2xl font-extrabold">{{ $payslip->guru->user->name }}</h2><p class="mt-2 text-sm text-slate-300">{{ $payslip->guru->kode_guru }} · {{ $monthOptions[$payslip->bulan] ?? $payslip->bulan }} {{ $payslip->tahun }}</p></div>
            <span class="w-fit rounded-full px-3 py-1.5 text-xs font-extrabold {{ $tones[$payslip->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $labels[$payslip->status] ?? $payslip->status }}</span>
        </header>
        <div class="p-5 sm:p-8">
            @if($canEdit)
                <form action="{{ route('admin.payslips.update',$payslip) }}" method="POST">@csrf @method('PUT')@include('admin.payslips._form')<div class="mt-7 flex justify-end"><button class="h-11 rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">Simpan perubahan</button></div></form>
            @else
                <div class="rounded-xl bg-slate-50 p-4 text-sm font-semibold text-slate-600">Slip yang sudah diajukan tidak dapat diubah. Ringkasan di bawah tetap dapat diperiksa.</div>
                <div class="mt-6">@include('admin.payslips._form')</div>
            @endif
            @if($payslip->rejection_note)<p class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><strong>Catatan penolakan:</strong> {{ $payslip->rejection_note }}</p>@endif
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-slate-400">Komponen</p><h2 class="mt-1 font-extrabold text-[#17233c]">Rincian perhitungan</h2></div>@if($canEdit)<a href="{{ route('admin.payslip-details.create',['payslip_id'=>$payslip->id]) }}" class="rounded-lg bg-[#17233c] px-3 py-2 text-xs font-extrabold text-white">+ Tambah rincian</a>@endif</header>
        <div class="divide-y divide-slate-100">
            @forelse($payslip->details as $detail)<div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6"><div><p class="text-sm font-bold text-slate-700">{{ $detail->nama_komponen }}</p><p class="mt-1 text-[10px] font-extrabold uppercase tracking-wider {{ $detail->jenis==='POTONGAN' ? 'text-red-500' : 'text-emerald-600' }}">{{ $detail->jenis==='POTONGAN' ? 'Potongan' : 'Penambahan' }}</p></div><div class="flex items-center gap-3"><p class="text-sm font-extrabold {{ $detail->jenis==='POTONGAN' ? 'text-red-600' : 'text-slate-800' }}">{{ $detail->jenis==='POTONGAN' ? '−' : '+' }} Rp {{ number_format((float)$detail->nominal,0,',','.') }}</p>@if($canEdit)<a href="{{ route('admin.payslip-details.edit',$detail) }}" class="text-xs font-bold text-[#9b6500]">Edit</a>@endif</div></div>@empty<p class="px-6 py-12 text-center text-sm text-slate-400">Belum ada rincian komponen.</p>@endforelse
        </div>
        <div class="flex flex-col justify-between gap-3 bg-[#fff9eb] px-5 py-5 sm:flex-row sm:items-center sm:px-6"><p class="text-xs font-bold uppercase tracking-wider text-[#9b6500]">Total gaji bersih</p><p class="text-2xl font-extrabold text-[#17233c]">Rp {{ number_format((float)$payslip->total_gaji_bersih,0,',','.') }}</p></div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-extrabold text-[#17233c]">Jejak persetujuan</h2><dl class="mt-4 space-y-3 text-sm"><div><dt class="text-xs font-bold text-slate-400">Diajukan</dt><dd class="mt-1 text-slate-700">{{ $payslip->submitted_at?->translatedFormat('d M Y, H:i') ?? 'Belum diajukan' }}</dd></div><div><dt class="text-xs font-bold text-slate-400">Diproses oleh</dt><dd class="mt-1 text-slate-700">{{ $payslip->approver?->name ?? '—' }}</dd></div><div><dt class="text-xs font-bold text-slate-400">Disetujui</dt><dd class="mt-1 text-slate-700">{{ $payslip->approved_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd></div></dl></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-extrabold text-[#17233c]">Pembayaran</h2><dl class="mt-4 space-y-3 text-sm"><div><dt class="text-xs font-bold text-slate-400">Dibayar</dt><dd class="mt-1 text-slate-700">{{ $payslip->paid_at?->translatedFormat('d M Y, H:i') ?? 'Belum dibayar' }}</dd></div><div><dt class="text-xs font-bold text-slate-400">Catatan</dt><dd class="mt-1 text-slate-700">{{ $payslip->payment_note ?: '—' }}</dd></div>@if($payslip->payment_proof_path)<div><a href="{{ route('files.payslips.payment-proof', $payslip) }}" target="_blank" rel="noopener" class="font-extrabold text-[#9b6500]">Lihat bukti transfer</a></div>@endif</dl></div>
    </section>
</div>
@endsection
