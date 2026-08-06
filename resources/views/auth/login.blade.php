<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Portal Payroll Sekolah</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#17233c] font-sans antialiased">
<main class="grid min-h-screen lg:grid-cols-[1.05fr_.95fr]">
    <section class="relative hidden overflow-hidden p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="absolute -left-32 top-1/3 size-96 rounded-full bg-[#ffbe3f]/15 blur-3xl"></div>
        <div class="absolute right-0 top-0 h-full w-px bg-white/10"></div>
        <div class="relative flex items-center gap-3">
            <span class="grid size-12 place-items-center rounded-2xl bg-[#ffbe3f] font-extrabold text-[#17233c]">PS</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-slate-400">Sistem Informasi Sekolah</p>
                <p class="font-extrabold">Portal Payroll</p>
            </div>
        </div>
        <div class="relative max-w-xl">
            <p class="mb-5 text-xs font-bold uppercase tracking-[.24em] text-[#ffca64]">Satu pintu, akses sesuai peran</p>
            <h1 class="text-5xl font-extrabold leading-[1.08] tracking-[-.04em]">Administrasi sekolah.<br>Lebih rapi, lebih jelas.</h1>
            <p class="mt-6 max-w-md text-base leading-7 text-slate-300">Administrator, kepala sekolah, dan guru masuk dari halaman yang sama. Portal otomatis menampilkan ruang kerja sesuai hak akses akun.</p>
        </div>
        <p class="relative text-xs text-slate-500">&copy; {{ date('Y') }} Sistem Informasi Sekolah</p>
    </section>

    <section class="flex min-h-screen items-center justify-center bg-[#f4f5f7] px-5 py-12 sm:px-10">
        <div class="w-full max-w-md">
            <div class="mb-9 lg:hidden">
                <span class="grid size-12 place-items-center rounded-2xl bg-[#ffbe3f] font-extrabold text-[#17233c]">PS</span>
            </div>
            <p class="text-xs font-extrabold uppercase tracking-[.2em] text-[#d98e00]">Selamat datang</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-[-.03em] text-[#17233c] sm:text-4xl">Masuk ke portal</h2>
            <p class="mt-3 text-sm leading-6 text-slate-500">Gunakan akun sekolah Anda. Hak akses akan ditentukan otomatis—karena pengguna seharusnya tidak perlu menebak dirinya sendiri.</p>

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('login.store') }}" method="POST" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-sm font-bold text-[#17233c]">Alamat email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        class="h-13 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"
                        placeholder="nama@sekolah.id">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-bold text-[#17233c]">Kata sandi</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        class="h-13 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#d98e00] focus:ring-4 focus:ring-amber-100"
                        placeholder="Masukkan kata sandi">
                </div>
                <label class="flex items-center gap-2.5 text-sm font-medium text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-[#17233c] focus:ring-[#ffbe3f]"> Ingat saya
                </label>
                <button class="flex h-13 w-full items-center justify-center rounded-xl bg-[#17233c] px-5 text-sm font-extrabold text-white shadow-lg shadow-slate-900/15 transition hover:bg-[#223250] focus:ring-4 focus:ring-slate-300">
                    Masuk
                </button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
