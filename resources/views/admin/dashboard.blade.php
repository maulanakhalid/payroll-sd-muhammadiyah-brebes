@extends('layouts.portal')

@section('title', 'Dashboard Admin')
@section('eyebrow', now()->translatedFormat('l, d F Y'))
@section('page-title', 'Ringkasan Administrasi')

@section('content')
@php
    $statusLabels = [
        'DRAFT' => 'Draft',
        'WAITING_APPROVAL' => 'Menunggu',
        'APPROVED' => 'Disetujui',
        'REJECTED' => 'Ditolak',
        'PAID' => 'Dibayar',
    ];
    $statusClasses = [
        'DRAFT' => 'bg-slate-100 text-slate-700',
        'WAITING_APPROVAL' => 'bg-amber-50 text-amber-700',
        'APPROVED' => 'bg-emerald-50 text-emerald-700',
        'REJECTED' => 'bg-red-50 text-red-700',
        'PAID' => 'bg-blue-50 text-blue-700',
    ];
@endphp

<div class="space-y-7">
    <section class="relative overflow-hidden rounded-[28px] bg-[#17233c] px-6 py-7 text-white shadow-xl shadow-slate-900/10 sm:px-8">
        <div class="absolute -right-12 -top-20 size-64 rounded-full border-[42px] border-white/[.04]"></div>
        <div class="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
            <div>
                <span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[.16em] text-[#ffca64]">Pusat kendali</span>
                <h2 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">Selamat bekerja, {{ str(auth()->user()->name)->before(' ') }}.</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">Pantau data pegawai, kehadiran, izin, dan alur penggajian sekolah dari satu ruang kerja.</p>
            </div>
            <a href="{{ route('admin.gurus.create') }}" class="inline-flex w-fit items-center gap-2 rounded-xl bg-[#ffbe3f] px-5 py-3 text-sm font-extrabold text-[#17233c] transition hover:bg-[#ffca64]">
                <x-guru.icon name="user" class="size-4" /> Tambah guru
            </a>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total guru', 'value' => $stats['total_gurus'], 'route' => 'admin.gurus.index', 'tone' => 'bg-blue-50 text-blue-700'],
            ['label' => 'Presensi hari ini', 'value' => $stats['today_attendances'], 'route' => 'admin.attendances.index', 'tone' => 'bg-emerald-50 text-emerald-700'],
            ['label' => 'Izin menunggu', 'value' => $stats['pending_leave_requests'], 'route' => 'admin.leave-requests.index', 'tone' => 'bg-amber-50 text-amber-700'],
            ['label' => 'Slip menunggu', 'value' => $stats['waiting_payslips'], 'route' => 'admin.payslips.index', 'tone' => 'bg-violet-50 text-violet-700'],
        ] as $stat)
            <a href="{{ route($stat['route']) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="grid size-10 place-items-center rounded-xl {{ $stat['tone'] }}"><x-guru.icon name="arrow" class="size-4" /></span>
                    <x-guru.icon name="arrow" class="size-4 text-slate-300 transition group-hover:translate-x-1 group-hover:text-amber-600" />
                </div>
                <p class="mt-5 text-3xl font-extrabold tracking-tight text-[#17233c]">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-bold uppercase tracking-[.12em] text-slate-400">{{ $stat['label'] }}</p>
            </a>
        @endforeach
    </section>

    <section class="grid gap-6 xl:grid-cols-2">
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6">
                <div><p class="text-xs font-bold uppercase tracking-[.14em] text-slate-400">Terbaru</p><h2 class="mt-1 font-extrabold text-[#17233c]">Pengajuan izin</h2></div>
                <a href="{{ route('admin.leave-requests.index') }}" class="text-xs font-extrabold text-[#9b6500] hover:underline">Lihat semua</a>
            </header>
            <div class="divide-y divide-slate-100">
                @forelse ($recentLeaveRequests as $leave)
                    <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-800">{{ $leave->guru->user->name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $leave->jenis }} · {{ $leave->tanggal_mulai->translatedFormat('d M') }}–{{ $leave->tanggal_selesai->translatedFormat('d M Y') }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $statusClasses[$leave->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statusLabels[$leave->status] ?? $leave->status }}</span>
                    </div>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-slate-400">Belum ada pengajuan izin.</p>
                @endforelse
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6">
                <div><p class="text-xs font-bold uppercase tracking-[.14em] text-slate-400">Payroll</p><h2 class="mt-1 font-extrabold text-[#17233c]">Slip gaji terbaru</h2></div>
                <a href="{{ route('admin.payslips.index') }}" class="text-xs font-extrabold text-[#9b6500] hover:underline">Kelola slip</a>
            </header>
            <div class="divide-y divide-slate-100">
                @forelse ($recentPayslips as $payslip)
                    <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-800">{{ $payslip->guru->user->name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)->translatedFormat('F Y') }} · Rp {{ number_format((float) $payslip->total_gaji_bersih, 0, ',', '.') }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $statusClasses[$payslip->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statusLabels[$payslip->status] ?? $payslip->status }}</span>
                    </div>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-slate-400">Belum ada slip gaji.</p>
                @endforelse
            </div>
        </article>
    </section>
</div>
@endsection
