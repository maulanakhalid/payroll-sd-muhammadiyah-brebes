@php($editing = isset($attendance))
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="guru_id" class="mb-2 block text-sm font-bold text-slate-700">Guru</label>
        <select id="guru_id" name="guru_id" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih guru</option>
            @foreach ($gurus as $guru)<option value="{{ $guru->id }}" @selected((string) old('guru_id', $editing ? $attendance->guru_id : '') === (string) $guru->id)>{{ $guru->kode_guru }} — {{ $guru->user->name }}</option>@endforeach
        </select>
        @error('guru_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tanggal" class="mb-2 block text-sm font-bold text-slate-700">Tanggal</label>
        <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', $editing ? $attendance->tanggal->format('Y-m-d') : now()->toDateString()) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('tanggal')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="status" class="mb-2 block text-sm font-bold text-slate-700">Status</label>
        <select id="status" name="status" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            @foreach ($statusOptions as $option)<option value="{{ $option }}" @selected(old('status', $editing ? $attendance->status : 'Alpa') === $option)>{{ $option }}</option>@endforeach
        </select>
        @error('status')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jam_masuk" class="mb-2 block text-sm font-bold text-slate-700">Jam masuk</label>
        <input id="jam_masuk" name="jam_masuk" type="time" value="{{ old('jam_masuk', $editing && $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : '') }}" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('jam_masuk')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jam_keluar" class="mb-2 block text-sm font-bold text-slate-700">Jam pulang</label>
        <input id="jam_keluar" name="jam_keluar" type="time" value="{{ old('jam_keluar', $editing && $attendance->jam_keluar ? substr($attendance->jam_keluar, 0, 5) : '') }}" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('jam_keluar')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    @foreach ([
        ['lat_masuk', 'Latitude masuk', '-6.200000'],
        ['long_masuk', 'Longitude masuk', '106.816666'],
        ['lat_keluar', 'Latitude pulang', '-6.200000'],
        ['long_keluar', 'Longitude pulang', '106.816666'],
    ] as [$name, $label, $placeholder])
        <div>
            <label for="{{ $name }}" class="mb-2 block text-sm font-bold text-slate-700">{{ $label }}</label>
            <input id="{{ $name }}" name="{{ $name }}" type="number" step="0.0000001" value="{{ old($name, $editing ? $attendance->{$name} : '') }}" placeholder="{{ $placeholder }}" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            @error($name)<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <div>
        <label for="foto_masuk" class="mb-2 block text-sm font-bold text-slate-700">Path foto masuk</label>
        <input id="foto_masuk" name="foto_masuk" value="{{ old('foto_masuk', $editing ? $attendance->foto_masuk : '') }}" maxlength="255" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('foto_masuk')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="foto_keluar" class="mb-2 block text-sm font-bold text-slate-700">Path foto pulang</label>
        <input id="foto_keluar" name="foto_keluar" value="{{ old('foto_keluar', $editing ? $attendance->foto_keluar : '') }}" maxlength="255" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('foto_keluar')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="keterangan_terlambat" class="mb-2 block text-sm font-bold text-slate-700">Keterangan keterlambatan</label>
        <textarea id="keterangan_terlambat" name="keterangan_terlambat" rows="3" maxlength="2000" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">{{ old('keterangan_terlambat', $editing ? $attendance->keterangan_terlambat : '') }}</textarea>
        @error('keterangan_terlambat')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="keterangan_pulang_awal" class="mb-2 block text-sm font-bold text-slate-700">Keterangan pulang lebih awal</label>
        <textarea id="keterangan_pulang_awal" name="keterangan_pulang_awal" rows="3" maxlength="2000" placeholder="Diisi jika guru pulang sebelum jam kerja selesai..." class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">{{ old('keterangan_pulang_awal', $editing ? $attendance->keterangan_pulang_awal : '') }}</textarea>
        @error('keterangan_pulang_awal')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    @if ($editing && $attendance->bukti_pulang_awal)
        <div class="sm:col-span-2">
            <p class="mb-2 text-sm font-bold text-slate-700">Bukti pulang awal</p>
            <a href="{{ route('files.attendances.bukti-pulang-awal', $attendance) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-xs font-extrabold text-amber-700 hover:bg-amber-100">
                Lihat bukti yang diunggah
            </a>
        </div>
    @endif
</div>
