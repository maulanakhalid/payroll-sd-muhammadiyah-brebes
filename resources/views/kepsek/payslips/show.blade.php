@extends('layouts.portal')
@section('title','Tinjau Slip Gaji')
@section('eyebrow','Payroll')
@section('page-title','Tinjau Slip Gaji')
@section('content')
@php
    $labels=['DRAFT'=>'Draft','WAITING_APPROVAL'=>'Menunggu persetujuan','APPROVED'=>'Disetujui','REJECTED'=>'Ditolak','PAID'=>'Dibayar'];
    $tones=['DRAFT'=>'bg-slate-100 text-slate-700','WAITING_APPROVAL'=>'bg-amber-100 text-amber-800','APPROVED'=>'bg-emerald-100 text-emerald-800','REJECTED'=>'bg-red-100 text-red-800','PAID'=>'bg-blue-100 text-blue-800'];
    $isOwnPayslip=auth()->user()->guru && (int) auth()->user()->guru->id === (int) $payslip->guru_id;
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('kepsek.payslips.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-slate-500"><x-guru.icon name="arrow" class="size-4 rotate-180"/> Kembali ke daftar</a>
    <article class="overflow-hidden rounded-[28px] border border-slate-200 bg-white shadow-sm">
        <header class="relative overflow-hidden bg-[#17233c] px-6 py-8 text-white sm:px-9">
            <div class="absolute -right-12 -top-20 size-64 rounded-full border-[42px] border-white/[.04]"></div>
            <div class="relative flex flex-col justify-between gap-6 sm:flex-row sm:items-end"><div><p class="text-xs font-bold uppercase tracking-[.18em] text-[#ffca64]">Slip #{{ $payslip->id }}</p><h2 class="mt-2 text-2xl font-extrabold">{{ $payslip->guru->user->name }}</h2><p class="mt-2 text-sm text-slate-300">{{ $payslip->guru->kode_guru }} · {{ \Carbon\Carbon::createFromDate($payslip->tahun,$payslip->bulan,1)->translatedFormat('F Y') }}</p></div><span class="w-fit rounded-full px-3 py-1.5 text-xs font-extrabold {{ $tones[$payslip->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $labels[$payslip->status] ?? $payslip->status }}</span></div>
        </header>
        <div class="grid grid-cols-3 divide-x divide-slate-100 border-b border-slate-100"><div class="p-4 text-center sm:p-6"><p class="text-2xl font-extrabold text-[#17233c]">{{ $payslip->total_kehadiran }}</p><p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Kehadiran</p></div><div class="p-4 text-center sm:p-6"><p class="text-2xl font-extrabold text-[#17233c]">{{ $payslip->total_terlambat }}</p><p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Terlambat</p></div><div class="p-4 text-center sm:p-6"><p class="text-2xl font-extrabold text-[#17233c]">{{ $payslip->total_jtm }}</p><p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Total JTM</p></div></div>
        <div class="px-5 py-6 sm:px-9 sm:py-8">
            <h3 class="text-sm font-extrabold text-[#17233c]">Rincian komponen</h3>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse($payslip->details as $detail)<div class="flex items-center justify-between gap-4 py-3.5"><div><p class="text-sm font-semibold text-slate-700">{{ $detail->nama_komponen }}</p><p class="mt-0.5 text-[10px] font-bold uppercase tracking-wider {{ $detail->jenis==='POTONGAN' ? 'text-red-500' : 'text-emerald-600' }}">{{ $detail->jenis==='POTONGAN' ? 'Potongan' : 'Penambahan' }}</p></div><p class="text-sm font-extrabold {{ $detail->jenis==='POTONGAN' ? 'text-red-600' : 'text-slate-800' }}">{{ $detail->jenis==='POTONGAN' ? '−' : '+' }} Rp {{ number_format((float)$detail->nominal,0,',','.') }}</p></div>@empty<p class="py-8 text-center text-sm text-slate-400">Belum ada rincian komponen.</p>@endforelse
            </div>
            <div class="mt-6 flex flex-col justify-between gap-4 rounded-2xl bg-[#fff9eb] p-5 sm:flex-row sm:items-center"><p class="text-xs font-bold uppercase tracking-wider text-[#9b6500]">Total gaji bersih</p><p class="text-2xl font-extrabold tracking-tight text-[#17233c]">Rp {{ number_format((float)$payslip->total_gaji_bersih,0,',','.') }}</p></div>
            @if($payslip->rejection_note)<p class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><strong>Catatan penolakan:</strong> {{ $payslip->rejection_note }}</p>@endif
            @if($payslip->payment_proof_path)<a href="{{ route('files.payslips.payment-proof', $payslip) }}" target="_blank" rel="noopener" class="mt-5 inline-flex text-sm font-extrabold text-[#9b6500]">Lihat bukti transfer</a>@endif
        </div>
    </article>

    @if($payslip->status==='WAITING_APPROVAL' && $isOwnPayslip)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-800">
            <h2 class="font-extrabold text-amber-900">Slip milik kepala sekolah</h2>
            <p class="mt-2">Slip ini tidak dapat disetujui atau ditolak oleh akun kepala sekolah sendiri. Persetujuan diproses oleh admin.</p>
        </section>
    @elseif($payslip->status==='WAITING_APPROVAL')
        <section class="grid gap-5 lg:grid-cols-2">
            <form action="{{ route('kepsek.payslips.approve',$payslip) }}" method="POST" data-confirm="Setelah disetujui, admin dapat langsung mencatat pembayaran slip ini." data-confirm-title="Setujui slip gaji?" data-confirm-button="Ya, setujui" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">@csrf @method('PATCH')<span class="grid size-10 place-items-center rounded-xl bg-emerald-600 text-white"><x-guru.icon name="check"/></span><h2 class="mt-4 font-extrabold text-emerald-900">Setujui slip gaji</h2><p class="mt-2 text-sm leading-6 text-emerald-800">Pastikan nilai dan seluruh komponen telah sesuai sebelum memberikan persetujuan.</p><button class="mt-5 w-full rounded-xl bg-emerald-600 px-5 py-3 text-sm font-extrabold text-white hover:bg-emerald-500">Setujui sekarang</button></form>
            <form action="{{ route('kepsek.payslips.reject',$payslip) }}" method="POST" class="rounded-2xl border border-red-200 bg-red-50 p-5">@csrf @method('PATCH')<span class="grid size-10 place-items-center rounded-xl bg-red-600 text-white"><x-guru.icon name="x"/></span><h2 class="mt-4 font-extrabold text-red-900">Kembalikan untuk diperbaiki</h2><label for="rejection_note" class="mb-2 mt-4 block text-xs font-bold text-red-800">Catatan penolakan</label><textarea id="rejection_note" name="rejection_note" required maxlength="2000" rows="4" class="w-full rounded-xl border border-red-200 bg-white px-4 py-3 text-sm outline-none focus:ring-4 focus:ring-red-100" placeholder="Jelaskan bagian yang perlu diperbaiki.">{{ old('rejection_note') }}</textarea>@error('rejection_note')<p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror<button class="mt-4 w-full rounded-xl bg-red-600 px-5 py-3 text-sm font-extrabold text-white hover:bg-red-500">Tolak slip gaji</button></form>
        </section>
    @else
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-extrabold text-[#17233c]">Riwayat keputusan</h2><div class="mt-4 grid gap-4 text-sm sm:grid-cols-3"><div><p class="text-xs font-bold text-slate-400">Diajukan</p><p class="mt-1 text-slate-700">{{ $payslip->submitted_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p></div><div><p class="text-xs font-bold text-slate-400">Diproses oleh</p><p class="mt-1 text-slate-700">{{ $payslip->approver?->name ?? '—' }}</p></div><div><p class="text-xs font-bold text-slate-400">Waktu keputusan</p><p class="mt-1 text-slate-700">{{ ($payslip->approved_at ?? $payslip->rejected_at)?->translatedFormat('d M Y, H:i') ?? '—' }}</p></div></div></section>
    @endif
</div>
@endsection
