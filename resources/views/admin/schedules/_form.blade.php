@php($editing = isset($schedule))
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="guru_id" class="mb-2 block text-sm font-bold text-slate-700">Guru</label>
        <select id="guru_id" name="guru_id" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih guru</option>
            @foreach ($gurus as $guru)<option value="{{ $guru->id }}" @selected((string) old('guru_id', $editing ? $schedule->guru_id : '') === (string) $guru->id)>{{ $guru->kode_guru }} — {{ $guru->user->name }}</option>@endforeach
        </select>
        @error('guru_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="hari" class="mb-2 block text-sm font-bold text-slate-700">Hari</label>
        <select id="hari" name="hari" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih hari</option>
            @foreach ($hariOptions as $option)<option value="{{ $option }}" @selected(old('hari', $editing ? $schedule->hari : '') === $option)>{{ $option }}</option>@endforeach
        </select>
        @error('hari')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="kelas" class="mb-2 block text-sm font-bold text-slate-700">Kelas</label>
        <input id="kelas" name="kelas" value="{{ old('kelas', $editing ? $schedule->kelas : '') }}" required maxlength="100" placeholder="Contoh: 4A" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('kelas')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="mata_pelajaran" class="mb-2 block text-sm font-bold text-slate-700">Mata pelajaran</label>
        <input id="mata_pelajaran" name="mata_pelajaran" value="{{ old('mata_pelajaran', $editing ? $schedule->mata_pelajaran : '') }}" required maxlength="255" placeholder="Contoh: Matematika" class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('mata_pelajaran')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jam_mulai" class="mb-2 block text-sm font-bold text-slate-700">Jam mulai</label>
        <input id="jam_mulai" name="jam_mulai" type="time" value="{{ old('jam_mulai', $editing ? substr((string) $schedule->jam_mulai, 0, 5) : '') }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('jam_mulai')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jam_selesai" class="mb-2 block text-sm font-bold text-slate-700">Jam selesai</label>
        <input id="jam_selesai" name="jam_selesai" type="time" value="{{ old('jam_selesai', $editing ? substr((string) $schedule->jam_selesai, 0, 5) : '') }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('jam_selesai')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jtm" class="mb-2 block text-sm font-bold text-slate-700">Jumlah JTM</label>
        <input id="jtm" name="jtm" type="number" min="1" max="24" value="{{ old('jtm', $editing ? $schedule->jtm : 1) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        <p class="mt-2 text-xs text-slate-400">Jumlah jam tatap muka untuk jadwal ini.</p>
        @error('jtm')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
