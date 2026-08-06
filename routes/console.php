<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Periksa setiap jam; command baru memproses setelah batas akhir presensi
// yang dikonfigurasi admin terlewati.
Schedule::command('attendance:mark-alpa')->hourly();
