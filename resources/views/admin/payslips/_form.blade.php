@php
    $editing=isset($payslip);
    $canEdit=!$editing || in_array($payslip->status,['DRAFT','REJECTED'],true);
@endphp
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="guru_id" class="mb-2 block text-sm font-bold text-slate-700">Guru</label>
        <select id="guru_id" name="guru_id" required @disabled(!$canEdit) class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none disabled:bg-slate-50 disabled:text-slate-500 focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih guru</option>
            @foreach($gurus as $guru)<option value="{{ $guru->id }}" @selected((string)old('guru_id',$editing ? $payslip->guru_id : '')===(string)$guru->id)>{{ $guru->kode_guru }} — {{ $guru->user->name }}</option>@endforeach
        </select>
        @error('guru_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="bulan" class="mb-2 block text-sm font-bold text-slate-700">Bulan</label>
        <select id="bulan" name="bulan" required @disabled(!$canEdit) class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none disabled:bg-slate-50 disabled:text-slate-500 focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"><option value="">Pilih bulan</option>@foreach($monthOptions as $number=>$label)<option value="{{ $number }}" @selected((string)old('bulan',$editing ? $payslip->bulan : now()->month)===(string)$number)>{{ $label }}</option>@endforeach</select>
        @error('bulan')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tahun" class="mb-2 block text-sm font-bold text-slate-700">Tahun</label>
        <input id="tahun" name="tahun" type="number" min="2000" max="2100" value="{{ old('tahun',$editing ? $payslip->tahun : now()->year) }}" required @disabled(!$canEdit) class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none disabled:bg-slate-50 disabled:text-slate-500 focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('tahun')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    @foreach([
        ['total_kehadiran','Total hari hadir',366],
        ['total_terlambat','Total terlambat',366],
        ['total_jtm','Total JTM',1000],
    ] as [$name,$label,$max])
        <div>
            <label for="{{ $name }}" class="mb-2 block text-sm font-bold text-slate-700">{{ $label }}</label>
            <input id="{{ $name }}" name="{{ $name }}" type="number" min="0" max="{{ $max }}" value="{{ old($name,$editing ? $payslip->{$name} : 0) }}" required @disabled(!$canEdit) class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none disabled:bg-slate-50 disabled:text-slate-500 focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            @error($name)<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <div>
        <label for="total_gaji_bersih" class="mb-2 block text-sm font-bold text-slate-700">Total gaji bersih</label>
        <div class="flex rounded-xl border border-slate-200 focus-within:border-[#d98e00] focus-within:ring-4 focus-within:ring-amber-100"><span class="grid place-items-center border-r border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-500">Rp</span><input id="total_gaji_bersih" name="total_gaji_bersih" type="number" step="0.01" value="{{ old('total_gaji_bersih',$editing ? $payslip->total_gaji_bersih : 0) }}" required @disabled(!$canEdit) class="h-12 min-w-0 flex-1 rounded-r-xl px-4 text-sm outline-none disabled:bg-slate-50 disabled:text-slate-500"></div>
        @error('total_gaji_bersih')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
