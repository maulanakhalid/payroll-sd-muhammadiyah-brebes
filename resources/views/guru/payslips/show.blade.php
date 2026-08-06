@extends('layouts.portal')
@section('title', 'Detail Slip Gaji')
@section('eyebrow', 'Penggajian')
@section('page-title', 'Detail Slip Gaji')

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
        'DRAFT' => 'bg-slate-400/15 text-slate-200',
        'WAITING_APPROVAL' => 'bg-amber-400/15 text-amber-200',
        'APPROVED' => 'bg-emerald-400/15 text-emerald-300',
        'REJECTED' => 'bg-red-400/15 text-red-200',
        'PAID' => 'bg-blue-400/15 text-blue-200',
    ];
    $steps = [
        ['key' => 'DRAFT', 'label' => 'Disiapkan', 'date' => $payslip->created_at],
        ['key' => 'WAITING_APPROVAL', 'label' => 'Diajukan', 'date' => $payslip->submitted_at],
        ['key' => 'APPROVED', 'label' => 'Disetujui', 'date' => $payslip->approved_at],
        ['key' => 'PAID', 'label' => 'Dibayar', 'date' => $payslip->paid_at],
    ];
    $order = ['DRAFT' => 0, 'REJECTED' => 1, 'WAITING_APPROVAL' => 1, 'APPROVED' => 2, 'PAID' => 3];
    $currentStep = $order[$payslip->status] ?? 0;
    $canDownload = in_array($payslip->status, ['APPROVED', 'PAID'], true);
    $dueDate = $payslip->paymentDueDate($paymentDay);
    $isDue = $payslip->isPaymentDue($paymentDay);
    $canFollowUp = $payslip->canBeFollowedUpByTeacher($paymentDay);
@endphp

<div class="mx-auto max-w-4xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('guru.payslips.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-[#17233c]">
            <x-guru.icon name="arrow" class="size-4 rotate-180" /> Kembali ke slip gaji
        </a>
        @if ($canDownload)
            <a href="{{ route('guru.payslips.pdf', $payslip) }}" class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#17233c] px-4 text-xs font-extrabold text-white transition hover:bg-[#223250]">
                <x-guru.icon name="file" class="size-4" /> Unduh PDF
            </a>
        @else
            <span class="inline-flex h-10 items-center gap-2 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-500">
                <x-guru.icon name="clock" class="size-4" /> PDF belum tersedia
            </span>
        @endif
    </div>

    <article class="overflow-hidden rounded-[28px] border border-slate-200 bg-white shadow-sm">
        <header class="relative overflow-hidden bg-[#17233c] px-6 py-8 text-white sm:px-9">
            <div class="absolute -right-12 -top-20 size-64 rounded-full border-[42px] border-white/[.04]"></div>
            <div class="relative flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-[#ffca64]">Slip gaji</p>
                    <h2 class="mt-2 text-2xl font-extrabold">{{ \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)->translatedFormat('F') }} {{ $payslip->tahun }}</h2>
                    <p class="mt-2 text-sm text-slate-300">{{ auth()->user()->name }} &middot; {{ auth()->user()->guru->kode_guru }}</p>
                </div>
                <span class="w-fit rounded-full px-3 py-1.5 text-xs font-extrabold {{ $tones[$payslip->status] ?? 'bg-slate-400/15 text-slate-200' }}">{{ $labels[$payslip->status] ?? $payslip->status }}</span>
            </div>
        </header>

        <section class="border-b border-slate-100 px-5 py-6 sm:px-9">
            <h3 class="text-sm font-extrabold text-[#17233c]">Progres penggajian</h3>
            <div class="mt-5 grid gap-4 sm:grid-cols-4">
                @foreach ($steps as $index => $step)
                    @php
                        $isDone = $index <= $currentStep && $payslip->status !== 'REJECTED';
                        $isCurrent = $index === $currentStep;
                    @endphp
                    <div class="relative">
                        <div class="flex items-center gap-3">
                            <span @class([
                                'grid size-9 shrink-0 place-items-center rounded-full border text-xs font-extrabold',
                                'border-[#ffbe3f] bg-[#ffbe3f] text-[#17233c]' => $isDone,
                                'border-red-200 bg-red-50 text-red-700' => $payslip->status === 'REJECTED' && $isCurrent,
                                'border-slate-200 bg-white text-slate-400' => ! $isDone && ! ($payslip->status === 'REJECTED' && $isCurrent),
                            ])>{{ $index + 1 }}</span>
                            <div>
                                <p class="text-sm font-extrabold text-[#17233c]">{{ $step['label'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">{{ $step['date'] ? $step['date']->translatedFormat('d M Y, H:i') : 'Belum' }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($payslip->status === 'REJECTED')
                <div class="mt-5 rounded-2xl bg-red-50 px-4 py-3 text-sm leading-6 text-red-700">
                    <strong>Slip ditolak.</strong> {{ $payslip->rejection_note ?: 'Admin perlu memperbaiki slip ini sebelum diajukan lagi.' }}
                </div>
            @endif
            @if (in_array($payslip->status, ['APPROVED', 'PAID'], true))
                <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Jadwal gajian</p>
                            <p class="mt-1 text-sm font-extrabold {{ $isDue && $payslip->status !== 'PAID' ? 'text-red-600' : 'text-[#17233c]' }}">{{ $dueDate->translatedFormat('d F Y') }}</p>
                            @if ($payslip->status === 'PAID')
                                <p class="mt-1 text-xs text-slate-500">Pembayaran sudah dicatat admin.</p>
                            @elseif ($payslip->payment_followed_up_at)
                                <p class="mt-1 text-xs text-amber-700">Difollow up pada {{ $payslip->payment_followed_up_at->translatedFormat('d F Y, H:i') }}.</p>
                            @elseif ($isDue)
                                <p class="mt-1 text-xs text-red-600">Sudah jatuh tempo dan belum dibayar.</p>
                            @else
                                <p class="mt-1 text-xs text-slate-500">Follow up tersedia setelah tanggal gajian.</p>
                            @endif
                        </div>
                        @if ($canFollowUp)
                            <form action="{{ route('guru.payslips.follow-up', $payslip) }}" method="POST">
                                @csrf
                                <button class="inline-flex h-11 items-center gap-2 rounded-xl bg-red-600 px-4 text-xs font-extrabold text-white transition hover:bg-red-700">
                                    <x-guru.icon name="alert" class="size-4" /> Follow up pembayaran
                                </button>
                            </form>
                        @endif
                    </div>
                    @error('payment')<p class="mt-3 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>
            @endif
        </section>

        <div class="grid grid-cols-3 divide-x divide-slate-100 border-b border-slate-100">
            <div class="p-4 text-center sm:p-6"><p class="text-2xl font-extrabold text-[#17233c]">{{ $payslip->total_kehadiran }}</p><p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Kehadiran</p></div>
            <div class="p-4 text-center sm:p-6"><p class="text-2xl font-extrabold text-[#17233c]">{{ $payslip->total_terlambat }}</p><p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Terlambat</p></div>
            <div class="p-4 text-center sm:p-6"><p class="text-2xl font-extrabold text-[#17233c]">{{ $payslip->total_jtm }}</p><p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Total JTM</p></div>
        </div>

        <div class="px-5 py-6 sm:px-9 sm:py-8">
            <h3 class="text-sm font-extrabold text-[#17233c]">Rincian komponen</h3>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($payslip->details as $detail)
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <div><p class="text-sm font-semibold text-slate-700">{{ $detail->nama_komponen }}</p><p class="mt-0.5 text-[10px] font-bold uppercase tracking-wider {{ $detail->jenis === 'POTONGAN' ? 'text-red-500' : 'text-emerald-600' }}">{{ $detail->jenis === 'POTONGAN' ? 'Potongan' : 'Penambahan' }}</p></div>
                        <p class="text-sm font-extrabold {{ $detail->jenis === 'POTONGAN' ? 'text-red-600' : 'text-slate-800' }}">{{ $detail->jenis === 'POTONGAN' ? '-' : '+' }} Rp {{ number_format((float) $detail->nominal, 0, ',', '.') }}</p>
                    </div>
                @empty
                    <p class="rounded-2xl bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-400">Rincian komponen belum tersedia.</p>
                @endforelse
            </div>
            <div class="mt-6 flex flex-col justify-between gap-4 rounded-2xl bg-[#fff9eb] p-5 sm:flex-row sm:items-center">
                <div><p class="text-xs font-bold uppercase tracking-wider text-[#9b6500]">Total gaji bersih</p>@if ($payslip->paid_at)<p class="mt-1 text-xs text-slate-500">Dibayar {{ $payslip->paid_at->translatedFormat('d F Y, H:i') }}</p>@endif</div>
                <p class="text-2xl font-extrabold tracking-tight text-[#17233c]">Rp {{ number_format((float) $payslip->total_gaji_bersih, 0, ',', '.') }}</p>
            </div>
            @if ($payslip->payment_proof_path)
                <a href="{{ route('files.payslips.payment-proof', $payslip) }}" target="_blank" rel="noopener" class="mt-5 inline-flex items-center gap-2 text-sm font-extrabold text-[#9b6500] hover:underline"><x-guru.icon name="file" class="size-4" /> Lihat bukti transfer</a>
            @elseif ($payslip->status === 'PAID')
                <p class="mt-5 rounded-2xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700">Pembayaran sudah dicatat, tetapi bukti transfer belum tersedia.</p>
            @endif
        </div>
    </article>
</div>
@endsection
