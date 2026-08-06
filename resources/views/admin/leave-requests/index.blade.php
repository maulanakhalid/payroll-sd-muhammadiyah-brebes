@extends('layouts.portal')
@section('title','Pengajuan Izin')
@section('eyebrow','Kehadiran')
@section('page-title','Pengajuan Izin')
@section('content')
@php
    $labels=['WAITING_APPROVAL'=>'Menunggu persetujuan','APPROVED'=>'Disetujui','REJECTED'=>'Ditolak'];
    $tones=['WAITING_APPROVAL'=>'bg-amber-50 text-amber-700','APPROVED'=>'bg-emerald-50 text-emerald-700','REJECTED'=>'bg-red-50 text-red-700'];
@endphp
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <form method="GET" class="grid flex-1 gap-3 sm:grid-cols-[minmax(220px,1fr)_190px_150px_auto]">
                <input name="q" value="{{ request('q') }}" placeholder="Cari guru atau alasan…" class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                <select name="status" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua status</option>@foreach($statusOptions as $option)<option value="{{ $option }}" @selected(request('status')===$option)>{{ $labels[$option] ?? $option }}</option>@endforeach</select>
                <select name="jenis" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua jenis</option>@foreach($jenisOptions as $option)<option value="{{ $option }}" @selected(request('jenis')===$option)>{{ $option }}</option>@endforeach</select>
                <button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700">Terapkan</button>
            </form>
            <a href="{{ route('admin.leave-requests.create') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">+ Buat pengajuan</a>
        </div>
        @if(request()->hasAny(['q','status','jenis']))<a href="{{ route('admin.leave-requests.index') }}" class="mt-3 inline-block text-xs font-bold text-[#9b6500]">Bersihkan filter</a>@endif
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($leaveRequests as $leaveRequest)
            <article class="grid gap-4 px-5 py-5 lg:grid-cols-[1.1fr_1.2fr_.85fr] lg:items-center sm:px-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2"><p class="text-sm font-extrabold text-[#17233c]">{{ $leaveRequest->guru->user->name }}</p><span class="rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-extrabold text-blue-700">{{ $leaveRequest->jenis }}</span></div>
                    <p class="mt-1 text-xs text-slate-400">{{ $leaveRequest->guru->kode_guru }} · {{ $leaveRequest->tanggal_mulai->translatedFormat('d M Y') }}–{{ $leaveRequest->tanggal_selesai->translatedFormat('d M Y') }}</p>
                    <p class="mt-3 line-clamp-2 text-sm leading-6 text-slate-600">{{ $leaveRequest->alasan }}</p>
                    @if($leaveRequest->lampiran_path)<a href="{{ route('files.leaves.attachment', $leaveRequest) }}" target="_blank" rel="noopener" class="mt-2 inline-flex text-xs font-bold text-[#9b6500] hover:underline">Lihat lampiran</a>@endif
                </div>
                <div>
                    <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-extrabold {{ $tones[$leaveRequest->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $labels[$leaveRequest->status] ?? $leaveRequest->status }}</span>
                    @if($leaveRequest->approver)<p class="mt-2 text-xs text-slate-500">Diproses oleh {{ $leaveRequest->approver->name }}</p>@endif
                    @if($leaveRequest->rejection_note)<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs leading-5 text-red-700">{{ $leaveRequest->rejection_note }}</p>@endif
                </div>
                <div class="flex flex-wrap justify-start gap-2 lg:justify-end">
                    @if($leaveRequest->status==='WAITING_APPROVAL')
                        <form action="{{ route('admin.leave-requests.approve',$leaveRequest) }}" method="POST" data-confirm="Pengajuan izin ini akan disetujui." data-confirm-title="Setujui pengajuan?" data-confirm-button="Ya, setujui">@csrf @method('PATCH')<button class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-extrabold text-white hover:bg-emerald-500">Setujui</button></form>
                        <details class="relative">
                            <summary class="cursor-pointer list-none rounded-lg bg-red-50 px-3 py-2 text-xs font-extrabold text-red-700">Tolak</summary>
                            <form action="{{ route('admin.leave-requests.reject',$leaveRequest) }}" method="POST" class="mt-2 w-full rounded-xl border border-slate-200 bg-white p-4 shadow-lg sm:w-72">@csrf @method('PATCH')<label class="mb-2 block text-xs font-bold text-slate-700">Alasan penolakan</label><textarea name="rejection_note" required maxlength="2000" rows="3" class="w-full rounded-lg border border-slate-200 p-2 text-xs"></textarea><button class="mt-2 w-full rounded-lg bg-red-600 px-3 py-2 text-xs font-extrabold text-white">Konfirmasi penolakan</button></form>
                        </details>
                        <a href="{{ route('admin.leave-requests.edit',$leaveRequest) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">Edit</a>
                        <form action="{{ route('admin.leave-requests.destroy',$leaveRequest) }}" method="POST" data-confirm="Pengajuan izin ini akan dihapus." data-confirm-title="Hapus pengajuan?" data-confirm-button="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></form>
                    @endif
                </div>
            </article>
        @empty
            <p class="px-6 py-16 text-center text-sm text-slate-400">Tidak ada pengajuan izin yang sesuai.</p>
        @endforelse
    </div>
    @if($leaveRequests->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $leaveRequests->links() }}</div>@endif
</section>
@endsection
