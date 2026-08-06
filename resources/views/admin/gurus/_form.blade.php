@php($editing = isset($guru))
<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="kode_guru" class="mb-2 block text-sm font-bold text-slate-700">Kode guru</label>
        <input id="kode_guru" value="{{ $editing ? $guru->kode_guru : $generatedCode }}" disabled class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-500">
        <p class="mt-2 text-xs text-slate-400">Kode dibuat otomatis oleh sistem.</p>
    </div>
    <div>
        <label for="nama_guru" class="mb-2 block text-sm font-bold text-slate-700">Nama lengkap</label>
        <input id="nama_guru" name="nama_guru" value="{{ old('nama_guru', $editing ? $guru->user->name : '') }}" required maxlength="255" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none transition focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('nama_guru')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="email" class="mb-2 block text-sm font-bold text-slate-700">Alamat email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $editing ? $guru->user->email : '') }}" required autocomplete="email" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none transition focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('email')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="status_pegawai" class="mb-2 block text-sm font-bold text-slate-700">Status pegawai</label>
        <select id="status_pegawai" name="status_pegawai" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih status</option>
            @foreach ($statusPegawaiOptions as $option)<option value="{{ $option }}" @selected(old('status_pegawai', $editing ? $guru->status_pegawai : '') === $option)>{{ $option }}</option>@endforeach
        </select>
        @error('status_pegawai')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="jabatan" class="mb-2 block text-sm font-bold text-slate-700">Jabatan</label>
        <select id="jabatan" name="jabatan" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih jabatan</option>
            @foreach ($jabatanOptions as $option)<option value="{{ $option }}" @selected(old('jabatan', $editing ? $guru->jabatan : '') === $option)>{{ $option }}</option>@endforeach
        </select>
        <p class="mt-2 text-xs text-slate-400">Jabatan Kepala Sekolah otomatis memperoleh akses persetujuan.</p>
        @error('jabatan')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="alamat" class="mb-2 block text-sm font-bold text-slate-700">Alamat</label>
        <textarea id="alamat" name="alamat" rows="4" required maxlength="5000" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">{{ old('alamat', $editing ? $guru->alamat : '') }}</textarea>
        @error('alamat')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
