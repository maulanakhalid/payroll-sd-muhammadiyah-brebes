@extends('layouts.portal')
@section('title','Slip Gaji')
@section('eyebrow','Payroll')
@section('page-title','Slip Gaji')
@section('content')
@php
    $labels = ['DRAFT' => 'Draft', 'WAITING_APPROVAL' => 'Menunggu persetujuan', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'PAID' => 'Dibayar'];
    $tones = ['DRAFT' => 'bg-slate-100 text-slate-700', 'WAITING_APPROVAL' => 'bg-amber-50 text-amber-700', 'APPROVED' => 'bg-emerald-50 text-emerald-700', 'REJECTED' => 'bg-red-50 text-red-700', 'PAID' => 'bg-blue-50 text-blue-700'];
@endphp

<div class="space-y-6">
    <section class="grid gap-4 xl:grid-cols-[1fr_auto]">
        <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[minmax(200px,1fr)_190px_145px_130px_auto]">
            <input name="q" value="{{ request('q') }}" placeholder="Cari guru atau kode..." class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <select name="status" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua status</option>@foreach($statusOptions as $option)<option value="{{ $option }}" @selected(request('status')===$option)>{{ $labels[$option] ?? $option }}</option>@endforeach</select>
            <select name="bulan" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua bulan</option>@foreach($monthOptions as $number=>$label)<option value="{{ $number }}" @selected((string)request('bulan')===(string)$number)>{{ $label }}</option>@endforeach</select>
            <input name="tahun" type="number" min="2000" max="2100" value="{{ request('tahun') }}" placeholder="Tahun" class="h-11 rounded-xl border border-slate-200 px-3 text-sm">
            <button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700">Terapkan</button>
            @if(request()->hasAny(['q','status','bulan','tahun']))<a href="{{ route('admin.payslips.index') }}" class="text-xs font-bold text-[#9b6500] sm:col-span-2 xl:col-span-5">Bersihkan filter</a>@endif
        </form>
        <div class="flex gap-2 xl:flex-col xl:self-center">
            <a href="{{ route('admin.payslips.export', request()->query()) }}" class="inline-flex h-11 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-sm font-extrabold text-emerald-700 hover:bg-emerald-100">Export Excel</a>
            <a href="{{ route('admin.payslips.create') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">+ Buat slip manual</a>
        </div>
    </section>

    <section class="rounded-2xl bg-[#17233c] p-5 text-white shadow-lg sm:p-6">
        <form action="{{ route('admin.payslips.generate') }}" method="POST" class="flex flex-col justify-between gap-5 lg:flex-row lg:items-end" data-confirm="Draft lama untuk periode ini dapat diperbarui dengan hasil perhitungan baru." data-confirm-title="Generate ulang payroll?" data-confirm-button="Ya, generate">@csrf
            <div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#ffca64]">Perhitungan massal</p><h2 class="mt-2 text-xl font-extrabold">Generate payroll bulanan</h2><p class="mt-2 max-w-xl text-sm leading-6 text-slate-300">Hitung ulang draft untuk seluruh guru berdasarkan presensi, jadwal, dan komponen aktif.</p></div>
            <div class="grid gap-3 sm:grid-cols-[180px_130px_auto]">
                <div><label for="generate_bulan" class="mb-1.5 block text-xs font-bold text-slate-300">Bulan</label><select id="generate_bulan" name="bulan" required class="h-11 w-full rounded-xl border border-white/15 bg-white px-3 text-sm text-slate-900">@foreach($monthOptions as $number=>$label)<option value="{{ $number }}" @selected((string)old('bulan',request('bulan',now()->month))===(string)$number)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="generate_tahun" class="mb-1.5 block text-xs font-bold text-slate-300">Tahun</label><input id="generate_tahun" name="tahun" type="number" min="2000" max="2100" value="{{ old('tahun',request('tahun',now()->year)) }}" required class="h-11 w-full rounded-xl border border-white/15 bg-white px-3 text-sm text-slate-900"></div>
                <button class="h-11 self-end rounded-xl bg-[#ffbe3f] px-5 text-sm font-extrabold text-[#17233c]">Generate</button>
            </div>
        </form>
    </section>

    <section class="grid gap-4">
        @forelse($payslips as $payslip)
            @php
                $isPaymentDue = $payslip->status === 'APPROVED' && $payslip->isPaymentDue($paymentDay);
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="grid gap-5 xl:grid-cols-[1.15fr_.7fr_1fr] xl:items-center">
                    <div class="flex items-start gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-[#fff5d9] text-[#9b6500]"><x-guru.icon name="wallet"/></span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate font-extrabold text-[#17233c]">{{ $payslip->guru->user->name }}</h2>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $tones[$payslip->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $labels[$payslip->status] ?? $payslip->status }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-400">{{ $payslip->guru->kode_guru }} &middot; Slip #{{ $payslip->id }}</p>
                            <p class="mt-2 text-xs font-semibold {{ $payslip->guru->hasBankAccount() ? 'text-emerald-700' : 'text-red-600' }}">
                                {{ $payslip->guru->hasBankAccount() ? $payslip->guru->bank_name.' - '.$payslip->guru->bank_account_number : 'Rekening belum lengkap' }}
                            </p>
                            <p class="mt-3 text-sm font-bold text-slate-600">{{ $monthOptions[$payslip->bulan] ?? $payslip->bulan }} {{ $payslip->tahun }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Gaji bersih</p>
                        <p class="mt-1 text-xl font-extrabold text-[#17233c]">Rp {{ number_format((float)$payslip->total_gaji_bersih,0,',','.') }}</p>
                        <p class="mt-2 text-xs text-slate-500">{{ $payslip->total_kehadiran }} hadir &middot; {{ $payslip->total_jtm }} JTM &middot; {{ $payslip->total_terlambat }} terlambat</p>
                        @if($isPaymentDue)<p class="mt-2 text-xs font-extrabold text-red-600">Sudah jatuh tempo pembayaran</p>@endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2 xl:justify-end">
                        <a href="{{ route('admin.payslips.edit',$payslip) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">{{ in_array($payslip->status,['DRAFT','REJECTED'],true) ? 'Edit' : 'Detail' }}</a>
                        @if(in_array($payslip->status,['DRAFT','REJECTED'],true))
                            <a href="{{ route('admin.payslip-details.create',['payslip_id'=>$payslip->id]) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">+ Rincian</a>
                            <form action="{{ route('admin.payslips.submit',$payslip) }}" method="POST" data-confirm="Slip ini akan diajukan ke kepala sekolah untuk persetujuan." data-confirm-title="Ajukan slip gaji?" data-confirm-button="Ya, ajukan">@csrf @method('PATCH')<button class="rounded-lg bg-amber-500 px-3 py-2 text-xs font-extrabold text-[#17233c]">Ajukan</button></form>
                            <form action="{{ route('admin.payslips.destroy',$payslip) }}" method="POST" data-confirm="Slip gaji beserta seluruh rinciannya akan dihapus." data-confirm-title="Hapus slip gaji?" data-confirm-button="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></form>
                        @endif
                        @if($payslip->status==='WAITING_APPROVAL' && $payslip->guru->user->role === 'kepsek')
                            <form action="{{ route('admin.payslips.approve',$payslip) }}" method="POST" data-confirm="Slip kepala sekolah akan disetujui oleh admin." data-confirm-title="Setujui slip kepsek?" data-confirm-button="Ya, setujui">@csrf @method('PATCH')<button class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-extrabold text-white">Approve kepsek</button></form>
                        @endif
                        @if($payslip->status==='APPROVED')
                            <details class="relative">
                                <summary class="cursor-pointer list-none rounded-lg bg-emerald-600 px-3 py-2 text-xs font-extrabold text-white">Catat pembayaran</summary>
                                <form action="{{ route('admin.payslips.payment',$payslip) }}" method="POST" enctype="multipart/form-data" class="absolute right-0 z-10 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-4 shadow-xl">@csrf<div class="mb-3 rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-600"><p class="font-extrabold text-slate-800">Rekening tujuan</p>@if($payslip->guru->hasBankAccount())<p class="mt-1">{{ $payslip->guru->bank_name }} - {{ $payslip->guru->bank_account_number }}</p><p>{{ $payslip->guru->bank_account_name }}</p>@else<p class="mt-1 font-bold text-red-600">Belum lengkap. Isi data rekening sebelum mencatat pembayaran.</p>@endif</div><label class="mb-2 block text-xs font-bold text-slate-700">Bukti transfer</label><input name="payment_proof" type="file" accept=".jpg,.jpeg,.png,.webp" required class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-bold"><label class="mb-2 mt-3 block text-xs font-bold text-slate-700">Catatan</label><textarea name="payment_note" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-200 p-2 text-xs"></textarea><button @disabled(! $payslip->guru->hasBankAccount()) class="mt-3 w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-extrabold text-white disabled:cursor-not-allowed disabled:opacity-50">Simpan dan tandai dibayar</button></form>
                            </details>
                        @endif
                    </div>
                </div>
                @if($payslip->rejection_note)<p class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-xs leading-5 text-red-700"><strong>Catatan penolakan:</strong> {{ $payslip->rejection_note }}</p>@endif
                @if($payslip->payment_followed_up_at)
                    <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-700"><strong>Follow up guru:</strong> diminta pada {{ $payslip->payment_followed_up_at->translatedFormat('d M Y, H:i') }}.</p>
                @endif
                @if($payslip->status==='PAID')
                    <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500"><span>Dibayar {{ $payslip->paid_at?->translatedFormat('d M Y, H:i') }}</span>@if($payslip->payment_proof_path)<a href="{{ route('files.payslips.payment-proof', $payslip) }}" target="_blank" rel="noopener" class="font-extrabold text-[#9b6500]">Lihat bukti transfer</a>@endif @if($payslip->payment_note)<span>&middot; {{ $payslip->payment_note }}</span>@endif</div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-20 text-center shadow-sm"><x-guru.icon name="wallet" class="mx-auto size-12 text-slate-300"/><p class="mt-4 font-bold text-slate-600">Belum ada slip gaji yang sesuai.</p></div>
        @endforelse
    </section>
    @if($payslips->hasPages())<div>{{ $payslips->links() }}</div>@endif
</div>
@endsection
