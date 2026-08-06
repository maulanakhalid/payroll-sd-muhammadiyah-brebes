@extends('layouts.portal')
@section('title', 'Pengajuan Izin')
@section('eyebrow', 'Kehadiran')
@section('page-title', 'Pengajuan Izin')

@section('content')
<div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6">
        <div><h2 class="font-extrabold text-[#17233c]">Daftar pengajuan</h2><p class="mt-1 text-xs text-slate-400">Pantau status izin, sakit, dan cuti.</p></div>
        <a href="{{ route('guru.leaves.create') }}" class="rounded-xl bg-[#17233c] px-4 py-2.5 text-xs font-extrabold text-white">+ Buat pengajuan</a>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse ($leaves as $leave)
            <div class="grid gap-4 px-5 py-5 sm:grid-cols-[.6fr_1.3fr_1fr] sm:items-center sm:px-6">
                <div><span class="inline-flex rounded-full bg-blue-50 px-3 py-1.5 text-xs font-extrabold text-blue-700">{{ $leave->jenis }}</span></div>
                <div><p class="text-sm font-extrabold text-[#17233c]">{{ $leave->tanggal_mulai->translatedFormat('d M Y') }} — {{ $leave->tanggal_selesai->translatedFormat('d M Y') }}</p><p class="mt-1 line-clamp-1 text-xs text-slate-500">{{ $leave->alasan }}</p>@if($leave->rejection_note)<p class="mt-2 text-xs font-semibold text-red-600">Catatan: {{ $leave->rejection_note }}</p>@endif</div>
                <div class="sm:text-right"><span @class([
                    'inline-flex rounded-full px-3 py-1.5 text-xs font-extrabold',
                    'bg-amber-50 text-amber-700' => $leave->status === 'WAITING_APPROVAL',
                    'bg-emerald-50 text-emerald-700' => $leave->status === 'APPROVED',
                    'bg-red-50 text-red-700' => $leave->status === 'REJECTED',
                ])>{{ match($leave->status) { 'WAITING_APPROVAL' => 'Menunggu persetujuan', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', default => $leave->status } }}</span></div>
            </div>
        @empty
            <div class="px-6 py-16 text-center"><x-guru.icon name="file" class="mx-auto size-10 text-slate-300" /><p class="mt-4 text-sm font-bold text-slate-600">Belum ada pengajuan izin.</p></div>
        @endforelse
    </div>
    @if ($leaves->hasPages()) <div class="border-t border-slate-100 px-5 py-4">{{ $leaves->links() }}</div> @endif
</div>
@endsection
