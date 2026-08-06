@php($editing=isset($guruSalaryComponent))
<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="guru_id" class="mb-2 block text-sm font-bold text-slate-700">Guru</label>
        <select id="guru_id" name="guru_id" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"><option value="">Pilih guru</option>@foreach($gurus as $guru)<option value="{{ $guru->id }}" @selected((string)old('guru_id',$editing ? $guruSalaryComponent->guru_id : '')===(string)$guru->id)>{{ $guru->kode_guru }} — {{ $guru->user->name }}</option>@endforeach</select>
        @error('guru_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="salary_component_id" class="mb-2 block text-sm font-bold text-slate-700">Komponen gaji</label>
        <select id="salary_component_id" name="salary_component_id" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"><option value="">Pilih komponen</option>@foreach($components as $component)<option value="{{ $component->id }}" @selected((string)old('salary_component_id',$editing ? $guruSalaryComponent->salary_component_id : '')===(string)$component->id)>{{ $component->nama_komponen }} · Rp {{ number_format((float)$component->default_nominal,0,',','.') }}</option>@endforeach</select>
        @error('salary_component_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="nominal_override" class="mb-2 block text-sm font-bold text-slate-700">Nominal khusus <span class="font-medium text-slate-400">(opsional)</span></label>
        <div class="flex rounded-xl border border-slate-200 focus-within:border-[#d98e00] focus-within:ring-4 focus-within:ring-amber-100"><span class="grid place-items-center border-r border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-500">Rp</span><input id="nominal_override" name="nominal_override" type="number" min="0" step="0.01" value="{{ old('nominal_override',$editing ? $guruSalaryComponent->nominal_override : '') }}" placeholder="Kosongkan untuk memakai nominal default" class="h-12 min-w-0 flex-1 rounded-r-xl px-4 text-sm outline-none"></div>
        <p class="mt-2 text-xs text-slate-400">Nilai ini menggantikan nominal default hanya untuk guru yang dipilih.</p>
        @error('nominal_override')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
