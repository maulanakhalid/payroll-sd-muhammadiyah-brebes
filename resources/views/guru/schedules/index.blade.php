@extends('layouts.portal')
@section('title', 'Jadwal Mengajar')
@section('eyebrow', 'Akademik')
@section('page-title', 'Jadwal Mengajar')

@section('content')
<div class="grid gap-5 xl:grid-cols-2">
    @php $hasSchedule = false; @endphp
    @foreach ($dayOrder as $day)
        @if ($schedules->has($day))
            @php $hasSchedule = true; @endphp
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-xl bg-[#fff5d9] text-[#9b6500]"><x-guru.icon name="calendar" class="size-4" /></span><h2 class="font-extrabold text-[#17233c]">{{ $day }}</h2></div>
                    <span class="text-xs font-bold text-slate-400">{{ $schedules[$day]->count() }} kelas</span>
                </header>
                <div class="divide-y divide-slate-100">
                    @foreach ($schedules[$day] as $schedule)
                        <div class="flex gap-4 px-5 py-4">
                            <div class="w-20 shrink-0"><p class="text-sm font-extrabold text-[#17233c]">{{ substr($schedule->jam_mulai, 0, 5) }}</p><p class="mt-1 text-xs text-slate-400">{{ substr($schedule->jam_selesai, 0, 5) }}</p></div>
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-bold text-slate-800">{{ $schedule->mata_pelajaran }}</p><p class="mt-1 text-xs text-slate-500">Kelas {{ $schedule->kelas }}</p></div>
                            <span class="self-center rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-500">{{ $schedule->jtm }} JTM</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</div>
@unless ($hasSchedule)
    <div class="rounded-2xl border border-slate-200 bg-white px-6 py-20 text-center shadow-sm"><x-guru.icon name="calendar" class="mx-auto size-12 text-slate-300" /><p class="mt-4 font-bold text-slate-600">Belum ada jadwal mengajar.</p></div>
@endunless
@endsection
