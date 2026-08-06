@php($editing = isset($leaveRequest))
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="guru_id" class="mb-2 block text-sm font-bold text-slate-700">Guru</label>
        <select id="guru_id" name="guru_id" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            <option value="">Pilih guru</option>
            @foreach($gurus as $guru)<option value="{{ $guru->id }}" @selected((string)old('guru_id',$editing ? $leaveRequest->guru_id : '') === (string)$guru->id)>{{ $guru->kode_guru }} — {{ $guru->user->name }}</option>@endforeach
        </select>
        @error('guru_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jenis" class="mb-2 block text-sm font-bold text-slate-700">Jenis pengajuan</label>
        <select id="jenis" name="jenis" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
            @foreach($jenisOptions as $option)<option value="{{ $option }}" @selected(old('jenis',$editing ? $leaveRequest->jenis : 'Izin') === $option)>{{ $option }}</option>@endforeach
        </select>
        @error('jenis')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div></div>
    <div>
        <label for="tanggal_mulai" class="mb-2 block text-sm font-bold text-slate-700">Tanggal mulai</label>
        <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai',$editing ? $leaveRequest->tanggal_mulai->format('Y-m-d') : now()->toDateString()) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('tanggal_mulai')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tanggal_selesai" class="mb-2 block text-sm font-bold text-slate-700">Tanggal selesai</label>
        <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai',$editing ? $leaveRequest->tanggal_selesai->format('Y-m-d') : now()->toDateString()) }}" required class="h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">
        @error('tanggal_selesai')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="alasan" class="mb-2 block text-sm font-bold text-slate-700">Alasan</label>
        <textarea id="alasan" name="alasan" rows="5" required maxlength="5000" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100">{{ old('alasan',$editing ? $leaveRequest->alasan : '') }}</textarea>
        @error('alasan')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="lampiran" class="mb-2 block text-sm font-bold text-slate-700">Lampiran <span class="font-medium text-slate-400">(opsional)</span></label>
        <input id="lampiran" name="lampiran" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-slate-200 text-sm text-slate-500 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:text-xs file:font-bold file:text-slate-700">
        <p class="mt-2 text-xs text-slate-400">PDF, JPG, atau PNG. Maksimal 5 MB.</p>
        @if($editing && $leaveRequest->lampiran_path)
            <div class="mt-3 flex flex-wrap items-center gap-4 rounded-xl bg-slate-50 px-4 py-3">
                <a href="{{ route('files.leaves.attachment', $leaveRequest) }}" target="_blank" rel="noopener" class="text-xs font-extrabold text-[#9b6500] hover:underline">Lihat lampiran saat ini</a>
                <label class="flex items-center gap-2 text-xs font-semibold text-red-600"><input type="checkbox" name="remove_lampiran" value="1" @checked(old('remove_lampiran')) class="size-4 rounded border-slate-300"> Hapus lampiran</label>
            </div>
        @endif
        @error('lampiran')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
