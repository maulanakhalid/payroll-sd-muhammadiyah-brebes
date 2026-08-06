@php($editing=isset($salaryComponent))
@php($typeLabels=['TETAP'=>'Tetap','PER_HARI'=>'Per hari hadir','PER_JTM'=>'Per JTM','POTONGAN'=>'Potongan'])
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="nama_komponen" class="mb-2 block text-sm font-bold text-slate-700">Nama komponen</label>
        <input id="nama_komponen" name="nama_komponen" value="{{ old('nama_komponen',$editing ? $salaryComponent->nama_komponen : '') }}" required maxlength="255" placeholder="Contoh: Gaji Pokok atau Honor JTM" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('nama_komponen')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jenis" class="mb-2 block text-sm font-bold text-slate-700">Cara hitung</label>
        <select id="jenis" name="jenis" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih cara hitung</option>
            @foreach($jenisOptions as $option)<option value="{{ $option }}" @selected(old('jenis',$editing ? $salaryComponent->jenis : '')===$option)>{{ $typeLabels[$option] ?? $option }}</option>@endforeach
        </select>
        @error('jenis')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="default_nominal" class="mb-2 block text-sm font-bold text-slate-700">Nominal default</label>
        <div class="flex rounded-xl border border-slate-200 focus-within:border-[#d98e00] focus-within:ring-4 focus-within:ring-amber-100"><span class="grid place-items-center border-r border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-500">Rp</span><input id="default_nominal" name="default_nominal" type="number" min="0" step="0.01" value="{{ old('default_nominal',$editing ? $salaryComponent->default_nominal : 0) }}" required class="h-12 min-w-0 flex-1 rounded-r-xl px-4 text-sm outline-none"></div>
        <p class="mt-2 text-xs text-slate-400">Dapat diganti per guru melalui menu Nominal Khusus.</p>
        @error('default_nominal')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
