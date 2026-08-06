@extends('layouts.portal')
@section('title', 'Slip Gaji')
@section('eyebrow', 'Penggajian')
@section('page-title', 'Slip Gaji')

@section('content')
@php
    $labels = [
        'DRAFT' => 'Draft',
        'WAITING_APPROVAL' => 'Menunggu persetujuan',
        'APPROVED' => 'Disetujui',
        'REJECTED' => 'Ditolak',
        'PAID' => 'Dibayar',
    ];
    $tones = [
        'DRAFT' => 'bg-slate-100 text-slate-700',
        'WAITING_APPROVAL' => 'bg-amber-50 text-amber-700',
        'APPROVED' => 'bg-emerald-50 text-emerald-700',
        'REJECTED' => 'bg-red-50 text-red-700',
        'PAID' => 'bg-blue-50 text-blue-700',
    ];
    $progress = [
        'DRAFT' => 25,
        'REJECTED' => 35,
        'WAITING_APPROVAL' => 50,
        'APPROVED' => 75,
        'PAID' => 100,
    ];
    $notes = [
        'DRAFT' => 'Slip sedang disiapkan admin.',
        'WAITING_APPROVAL' => 'Slip sudah diajukan ke kepala sekolah.',
        'APPROVED' => 'Slip sudah disetujui dan menunggu pembayaran.',
        'REJECTED' => 'Slip perlu diperbaiki admin.',
        'PAID' => 'Gaji sudah dicatat dibayar.',
    ];
@endphp

<div class="space-y-4">
    @forelse ($payslips as $payslip)
        @php
            $dueDate = $payslip->paymentDueDate($paymentDay);
            $isDue = $payslip->isPaymentDue($paymentDay);
            $canFollowUp = $payslip->canBeFollowedUpByTeacher($paymentDay);
        @endphp
        <a href="{{ route('guru.payslips.show', $payslip) }}" class="group grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md lg:grid-cols-[auto_1fr_auto] lg:items-center sm:p-6">
            <span class="grid size-12 place-items-center rounded-2xl bg-[#fff5d9] text-[#9b6500]"><x-guru.icon name="wallet" /></span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-extrabold text-[#17233c]">{{ \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)->translatedFormat('F') }} {{ $payslip->tahun }}</h2>
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide {{ $tones[$payslip->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $labels[$payslip->status] ?? $payslip->status }}</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">{{ $payslip->total_kehadiran }} hari hadir &middot; {{ $payslip->total_jtm }} JTM &middot; {{ $payslip->total_terlambat }} terlambat</p>
                <div class="mt-4 max-w-xl">
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-[#ffbe3f]" style="width: {{ $progress[$payslip->status] ?? 0 }}%"></div>
                    </div>
                    <p class="mt-2 text-xs font-semibold text-slate-500">{{ $notes[$payslip->status] ?? 'Status slip sedang diproses.' }}</p>
                </div>
                @if ($payslip->status === 'APPROVED')
                    <p class="mt-3 text-xs font-bold {{ $isDue ? 'text-red-600' : 'text-slate-500' }}">
                        Jadwal gajian {{ $dueDate->translatedFormat('d F Y') }}{{ $isDue ? ' &middot; sudah jatuh tempo' : '' }}
                    </p>
                @endif
            </div>
            <div class="flex items-center justify-between gap-5 sm:justify-end sm:text-right">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Gaji bersih</p>
                    <p class="mt-1 text-lg font-extrabold text-[#17233c]">Rp {{ number_format((float) $payslip->total_gaji_bersih, 0, ',', '.') }}</p>
                    @if ($payslip->payment_proof_path)
                        <span class="mt-2 inline-flex text-xs font-extrabold text-[#9b6500]">Bukti bayar tersedia</span>
                    @elseif ($payslip->payment_followed_up_at)
                        <span class="mt-2 inline-flex text-xs font-extrabold text-amber-700">Sudah difollow up</span>
                    @elseif ($canFollowUp)
                        <span class="mt-2 inline-flex text-xs font-extrabold text-red-600">Bisa follow up</span>
                    @endif
                </div>
                <x-guru.icon name="arrow" class="text-slate-300 transition group-hover:translate-x-1 group-hover:text-[#d98e00]" />
            </div>
        </a>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-6 py-20 text-center shadow-sm"><x-guru.icon name="wallet" class="mx-auto size-12 text-slate-300" /><p class="mt-4 font-bold text-slate-600">Belum ada progres penggajian.</p></div>
    @endforelse
    @if ($payslips->hasPages()) <div class="pt-3">{{ $payslips->links() }}</div> @endif
</div>
@endsection
