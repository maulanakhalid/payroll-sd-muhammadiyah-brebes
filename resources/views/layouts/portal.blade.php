<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal') · Payroll Sekolah</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#f4f5f7] font-sans text-slate-900 antialiased">
@php
    $user = auth()->user();
    $navigation = match ($user->role) {
        'admin' => [
            ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Ringkasan', 'icon' => 'home'],
            ['route' => 'admin.gurus.index', 'pattern' => 'admin.gurus.*', 'label' => 'Kelola Akun', 'icon' => 'users'],
            ['route' => 'admin.bank-accounts.index', 'pattern' => 'admin.bank-accounts.*', 'label' => 'Data Rekening', 'icon' => 'wallet'],
            ['route' => 'admin.schedules.index', 'pattern' => 'admin.schedules.*', 'label' => 'Jadwal Mengajar', 'icon' => 'calendar'],
            ['route' => 'admin.attendances.index', 'pattern' => 'admin.attendances.*', 'label' => 'Rekap Presensi', 'icon' => 'clock'],
            ['route' => 'admin.leave-requests.index', 'pattern' => 'admin.leave-requests.*', 'label' => 'Pengajuan Izin', 'icon' => 'file'],
            ['route' => 'admin.salary-components.index', 'pattern' => 'admin.salary-components.*', 'label' => 'Komponen Gaji', 'icon' => 'wallet'],
            ['route' => 'admin.guru-salary-components.index', 'pattern' => 'admin.guru-salary-components.*', 'label' => 'Nominal Khusus', 'icon' => 'calculator'],
            ['route' => 'admin.payslips.index', 'pattern' => 'admin.payslip*', 'label' => 'Slip Gaji', 'icon' => 'wallet'],
            ['route' => 'admin.settings.index', 'pattern' => 'admin.settings.*', 'label' => 'Pengaturan', 'icon' => 'settings'],
        ],
        'kepsek' => [
            ['route' => 'kepsek.dashboard', 'pattern' => 'kepsek.dashboard', 'label' => 'Ringkasan', 'icon' => 'home'],
            ['route' => 'guru.attendance.create', 'pattern' => 'guru.attendance.create', 'label' => 'Presensi', 'icon' => 'camera'],
            ['route' => 'guru.attendance.index', 'pattern' => 'guru.attendance.index', 'label' => 'Riwayat', 'icon' => 'clock'],
            ['route' => 'kepsek.payslips.index', 'pattern' => 'kepsek.payslips.*', 'label' => 'Persetujuan Gaji', 'icon' => 'check-circle'],
        ],
        default => [
            ['route' => 'guru.dashboard', 'pattern' => 'guru.dashboard', 'label' => 'Beranda', 'icon' => 'home'],
            ['route' => 'guru.attendance.create', 'pattern' => 'guru.attendance.create', 'label' => 'Presensi', 'icon' => 'camera'],
            ['route' => 'guru.attendance.index', 'pattern' => 'guru.attendance.index', 'label' => 'Riwayat', 'icon' => 'clock'],
            ['route' => 'guru.schedules.index', 'pattern' => 'guru.schedules.*', 'label' => 'Jadwal', 'icon' => 'calendar'],
            ['route' => 'guru.payslips.index', 'pattern' => 'guru.payslips.*', 'label' => 'Slip Gaji', 'icon' => 'wallet'],
            ['route' => 'guru.leaves.index', 'pattern' => 'guru.leaves.*', 'label' => 'Pengajuan Izin', 'icon' => 'file'],
        ],
    };
    $portalName = match ($user->role) {
        'admin' => 'Ruang Admin',
        'kepsek' => 'Ruang Kepsek',
        default => 'Ruang Guru',
    };
    $userMeta = $user->guru?->kode_guru ?? $user->email;
@endphp

<div id="portal-backdrop" class="fixed inset-0 z-40 hidden bg-slate-950/55 backdrop-blur-sm lg:hidden"></div>
<aside id="portal-sidebar" class="fixed inset-y-0 left-0 z-50 hidden w-[280px] flex-col bg-[#17233c] text-white shadow-2xl lg:flex lg:w-[264px] lg:shadow-none">
    <div class="flex h-24 items-center justify-between px-6">
        <a href="{{ route('portal') }}" class="flex items-center gap-3">
            <span class="grid size-11 place-items-center rounded-2xl bg-[#ffbe3f] font-extrabold text-[#17233c] shadow-lg shadow-black/10">PS</span>
            <span>
                <span class="block text-[10px] font-bold uppercase tracking-[.2em] text-slate-400">Portal Sekolah</span>
                <span class="mt-1 block text-lg font-extrabold tracking-tight">{{ $portalName }}</span>
            </span>
        </a>
        <button id="portal-close" class="grid size-9 place-items-center rounded-xl text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
            <x-guru.icon name="x" />
        </button>
    </div>

    <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto px-4 pb-5">
        <p class="mb-3 px-3 pt-4 text-[10px] font-bold uppercase tracking-[.22em] text-slate-500">Menu utama</p>
        @foreach ($navigation as $item)
            @php $active = request()->routeIs($item['pattern']); @endphp
            <a href="{{ route($item['route']) }}"
               @class([
                   'group flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-semibold transition',
                   'bg-white text-[#17233c] shadow-sm' => $active,
                   'text-slate-300 hover:bg-white/8 hover:text-white' => ! $active,
               ])>
                <x-guru.icon :name="$item['icon']" class="{{ $active ? 'text-[#d98e00]' : 'text-slate-400 group-hover:text-white' }}" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4">
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl p-3 transition hover:bg-white/8">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#263755] text-sm font-extrabold text-[#ffca64]">
                {{ str($user->name)->substr(0, 2)->upper() }}
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-bold">{{ $user->name }}</span>
                <span class="block truncate text-xs text-slate-400">{{ $userMeta }}</span>
            </span>
            <x-guru.icon name="arrow" class="size-4 text-slate-500" />
        </a>
    </div>
</aside>

<div class="lg:pl-[264px]">
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-[#f4f5f7]/90 backdrop-blur-xl">
        <div class="mx-auto flex h-20 max-w-[1440px] items-center justify-between gap-4 px-5 sm:px-8 lg:px-10">
            <div class="flex min-w-0 items-center gap-3">
                <button id="portal-open" class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-slate-600 shadow-sm ring-1 ring-slate-200 lg:hidden" aria-label="Buka menu">
                    <x-guru.icon name="menu" />
                </button>
                <div class="min-w-0">
                    <p class="truncate text-xs font-bold uppercase tracking-[.16em] text-slate-400">@yield('eyebrow', $user->role_label)</p>
                    <h1 class="mt-1 truncate text-xl font-extrabold tracking-tight text-[#17233c] sm:text-2xl">@yield('page-title', 'Beranda')</h1>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <span class="hidden rounded-full bg-amber-100 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-amber-800 sm:inline-flex">{{ $user->role_label }}</span>
                <a href="{{ route('profile.edit') }}" class="grid size-10 place-items-center rounded-xl bg-white text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:text-[#17233c]" aria-label="Profil">
                    <x-guru.icon name="user" />
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="grid size-10 place-items-center rounded-xl bg-white text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:text-red-600" aria-label="Keluar">
                        <x-guru.icon name="logout" />
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-5 pb-12 pt-7 sm:px-8 lg:px-10">
        <script type="application/json" id="flash-messages">@json(['success' => session('success'), 'warning' => session('warning'), 'errors' => $errors->all()])</script>

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-800">
                <div class="flex items-start gap-3">
                    <x-guru.icon name="alert" class="mt-0.5 shrink-0 text-red-600" />
                    <div>
                        <p class="font-bold">Ada data yang perlu diperiksa.</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
(() => {
    const sidebar = document.getElementById('portal-sidebar');
    const backdrop = document.getElementById('portal-backdrop');
    const open = () => {
        sidebar.classList.remove('hidden');
        sidebar.classList.add('flex');
        backdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };
    const close = () => {
        sidebar.classList.add('hidden');
        sidebar.classList.remove('flex');
        backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };
    document.getElementById('portal-open')?.addEventListener('click', open);
    document.getElementById('portal-close')?.addEventListener('click', close);
    backdrop?.addEventListener('click', close);
})();
</script>
@stack('scripts')
</body>
</html>
