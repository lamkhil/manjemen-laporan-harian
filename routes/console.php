<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi pengunjung SIPINTAR dari SSO DPMPTSP tiap jam (pivot per tanggal).
Schedule::command('sync:sipintar')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Sinkronisasi pengunjung Website dari SSO DPMPTSP tiap jam (pivot per tanggal).
Schedule::command('sync:website')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Sinkronisasi percakapan TAKON SOBAT dari Mekari Qontak tiap jam (pivot per tanggal).
Schedule::command('sync:takon')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Sinkronisasi statistik pengunjung website dari Google Analytics 4 tiap jam.
Schedule::command('sync:ga')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Laporan PDF otomatis ke grup Telegram tiap hari 16:30 WIB (harian; tiap Jumat
// otomatis menyertakan Rekap Semua mingguan).
Schedule::command('report:telegram')
    ->timezone('Asia/Jakarta')
    ->dailyAt('16:30')
    ->withoutOverlapping()
    ->runInBackground();

// Pesan WhatsApp terjadwal (sekali/berulang) dievaluasi tiap menit (WIB).
Schedule::command('whatsapp:dispatch-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
