@extends('layouts.portal')
@section('title','Rincian Slip Gaji')
@section('eyebrow','Payroll')
@section('page-title','Rincian Slip Gaji')
@section('content')
@php($typeLabels=['PENAMBAHAN'=>'Penambahan','POTONGAN'=>'Potongan'])
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <form method="GET" class="grid flex-1 gap-3 sm:grid-cols-[minmax(220px,1fr)_170px_150px_auto]">
                <input name="q" value="{{ request('q') }}" placeholder="Cari komponen atau guru…" class="h-11 rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
                <select name="jenis" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm"><option value="">Semua jenis</option>@foreach($jenisOptions as $option)<option value="{{ $option }}" @selected(request('jenis')===$option)>{{ $typeLabels[$option] ?? $option }}</option>@endforeach</select>
                <input name="payslip_id" type="number" min="1" value="{{ request('payslip_id') }}" placeholder="ID slip" class="h-11 rounded-xl border border-slate-200 px-3 text-sm">
                <button class="h-11 rounded-xl bg-slate-100 px-4 text-xs font-extrabold text-slate-700">Terapkan</button>
            </form>
            <a href="{{ route('admin.payslip-details.create') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white">+ Tambah rincian</a>
        </div>
        @if(request()->hasAny(['q','jenis','payslip_id']))<a href="{{ route('admin.payslip-details.index') }}" class="mt-3 inline-block text-xs font-bold text-[#9b6500]">Bersihkan filter</a>@endif
    </div>
    <div class="overflow-x-auto"><table class="min-w-[900px] w-full text-left"><thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-400"><tr><th class="px-6 py-3.5">Slip</th><th class="px-4 py-3.5">Guru</th><th class="px-4 py-3.5">Komponen</th><th class="px-4 py-3.5">Jenis</th><th class="px-4 py-3.5 text-right">Nominal</th><th class="px-6 py-3.5 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse($payslipDetails as $detail)
            <tr class="hover:bg-slate-50/70"><td class="px-6 py-4"><p class="text-sm font-extrabold text-[#17233c]">#{{ $detail->payslip_id }}</p><p class="mt-1 text-xs text-slate-400">{{ \Carbon\Carbon::createFromDate($detail->payslip->tahun,$detail->payslip->bulan,1)->translatedFormat('M Y') }}</p></td><td class="px-4 py-4"><p class="text-sm font-bold text-slate-700">{{ $detail->payslip->guru->user->name }}</p><p class="mt-1 text-xs text-slate-400">{{ $detail->payslip->guru->kode_guru }}</p></td><td class="px-4 py-4 text-sm font-semibold text-slate-700">{{ $detail->nama_komponen }}</td><td class="px-4 py-4"><span @class(['rounded-full px-2.5 py-1 text-xs font-extrabold','bg-red-50 text-red-700'=>$detail->jenis==='POTONGAN','bg-emerald-50 text-emerald-700'=>$detail->jenis==='PENAMBAHAN'])>{{ $typeLabels[$detail->jenis] ?? $detail->jenis }}</span></td><td class="px-4 py-4 text-right text-sm font-extrabold {{ $detail->jenis==='POTONGAN' ? 'text-red-600' : 'text-slate-800' }}">{{ $detail->jenis==='POTONGAN' ? '−' : '+' }} Rp {{ number_format((float)$detail->nominal,0,',','.') }}</td><td class="px-6 py-4"><div class="flex justify-end gap-2">@if(in_array($detail->payslip->status,['DRAFT','REJECTED'],true))<a href="{{ route('admin.payslip-details.edit',$detail) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">Edit</a><form action="{{ route('admin.payslip-details.destroy',$detail) }}" method="POST" data-confirm="Rincian slip ini akan dihapus dan total gaji dihitung ulang." data-confirm-title="Hapus rincian?" data-confirm-button="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></form>@else<span class="text-xs font-semibold text-slate-400">Terkunci</span>@endif</div></td></tr>
        @empty<tr><td colspan="6" class="px-6 py-16 text-center text-sm text-slate-400">Tidak ada rincian slip yang sesuai.</td></tr>@endforelse
    </tbody></table></div>
    @if($payslipDetails->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $payslipDetails->links() }}</div>@endif
</section>
@endsection
