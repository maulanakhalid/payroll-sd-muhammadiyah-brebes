@php($editing=isset($payslipDetail))
@php($typeLabels=['PENAMBAHAN'=>'Penambahan','POTONGAN'=>'Potongan'])
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="payslip_id" class="mb-2 block text-sm font-bold text-slate-700">Slip gaji</label>
        <select id="payslip_id" name="payslip_id" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih slip gaji</option>
            @foreach($payslips as $payslip)
                <option value="{{ $payslip->id }}" @selected((string)old('payslip_id',$editing ? $payslipDetail->payslip_id : request('payslip_id'))===(string)$payslip->id)>
                    #{{ $payslip->id }} · {{ $payslip->guru->user->name }} · {{ \Carbon\Carbon::createFromDate($payslip->tahun,$payslip->bulan,1)->translatedFormat('F Y') }}
                </option>
            @endforeach
        </select>
        @error('payslip_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="nama_komponen" class="mb-2 block text-sm font-bold text-slate-700">Nama komponen</label>
        <input id="nama_komponen" name="nama_komponen" value="{{ old('nama_komponen',$editing ? $payslipDetail->nama_komponen : '') }}" required maxlength="255" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('nama_komponen')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jenis" class="mb-2 block text-sm font-bold text-slate-700">Jenis rincian</label>
        <select id="jenis" name="jenis" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"><option value="">Pilih jenis</option>@foreach($jenisOptions as $option)<option value="{{ $option }}" @selected(old('jenis',$editing ? $payslipDetail->jenis : '')===$option)>{{ $typeLabels[$option] ?? $option }}</option>@endforeach</select>
        @error('jenis')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="nominal" class="mb-2 block text-sm font-bold text-slate-700">Nominal</label>
        <div class="flex rounded-xl border border-slate-200 focus-within:border-[#d98e00] focus-within:ring-4 focus-within:ring-amber-100"><span class="grid place-items-center border-r border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-500">Rp</span><input id="nominal" name="nominal" type="number" min="0.01" step="0.01" value="{{ old('nominal',$editing ? $payslipDetail->nominal : 0) }}" required class="h-12 min-w-0 flex-1 rounded-r-xl px-4 text-sm outline-none"></div>
        @error('nominal')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
