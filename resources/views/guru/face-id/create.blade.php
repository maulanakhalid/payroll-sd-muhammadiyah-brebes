<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftarkan Face ID · Portal Payroll Sekolah</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/face-id-enroll.js'])
</head>
<body class="min-h-screen bg-[#17233c] font-sans antialiased">
<div class="mx-auto flex min-h-screen max-w-md flex-col px-5 py-8 sm:py-12">
    <div class="mb-6 flex items-center justify-between text-white">
        <div class="flex items-center gap-3">
            <span class="grid size-11 place-items-center rounded-2xl bg-[#ffbe3f] font-extrabold text-[#17233c]">PS</span>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[.2em] text-slate-400">Langkah wajib</p>
                <p class="font-extrabold">Daftarkan Face ID</p>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="rounded-xl bg-white/10 px-3.5 py-2 text-xs font-bold text-slate-200 hover:bg-white/20">Keluar</button>
        </form>
    </div>

    <div class="rounded-2xl bg-amber-400/10 px-4 py-3 text-sm leading-6 text-amber-200 ring-1 ring-amber-400/20">
        Sebelum bisa menggunakan portal, wajah Anda perlu didaftarkan sekali sebagai Face ID. Data ini dipakai untuk memvalidasi setiap presensi harian Anda.
    </div>

    <section class="mt-6 overflow-hidden rounded-[28px] bg-[#0e1729] shadow-xl shadow-slate-900/20">
        <div class="relative aspect-square overflow-hidden bg-black">
            <video id="enroll-camera" class="size-full object-cover [transform:scaleX(-1)]" autoplay muted playsinline></video>
            <div id="enroll-placeholder" class="absolute inset-0 grid place-items-center bg-[#10192c] text-center text-slate-400">
                <div>
                    <x-guru.icon name="camera" class="mx-auto size-10" />
                    <p class="mt-3 text-sm font-semibold">Menyiapkan kamera &amp; model wajah...</p>
                </div>
            </div>
            <div class="pointer-events-none absolute inset-0 grid place-items-center">
                <div id="enroll-oval" class="aspect-[3/4] h-[72%] rounded-[50%] ring-4 ring-white/25 transition-colors"></div>
            </div>
            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent px-5 pb-5 pt-14 text-center">
                <p id="enroll-status" class="text-sm font-bold text-white">Posisikan wajah Anda di dalam bingkai</p>
                <div class="mx-auto mt-3 h-1.5 w-full max-w-[220px] overflow-hidden rounded-full bg-white/15">
                    <div id="enroll-progress" class="h-full w-0 rounded-full bg-emerald-400 transition-all"></div>
                </div>
            </div>
        </div>
    </section>

    <p id="enroll-error" class="mt-4 hidden rounded-xl bg-red-400/10 px-3 py-2.5 text-xs font-semibold text-red-300"></p>

    <form id="enroll-form" action="{{ route('guru.face-id.store') }}" method="POST" class="mt-5">
        @csrf
        <input type="hidden" name="descriptor" id="enroll-descriptor">
        <button type="submit" id="enroll-submit" disabled class="h-13 w-full rounded-xl bg-emerald-500 text-sm font-extrabold text-white transition enabled:hover:bg-emerald-400 disabled:cursor-not-allowed disabled:opacity-40">
            Daftarkan Face ID
        </button>
    </form>
    <p class="mt-4 text-center text-xs leading-5 text-slate-500">Pastikan wajah terlihat jelas dan pencahayaan cukup. Lepas masker atau kacamata gelap saat pendaftaran.</p>
</div>
</body>
</html>
