<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi pengunjung SIPINTAR dari SSO DPMPTSP tiap 3 jam (pivot per tanggal).
Schedule::command('sync:sipintar')
    ->everyThreeHours()
    ->withoutOverlapping()
    ->runInBackground();

// Sinkronisasi pengunjung Website dari SSO DPMPTSP tiap 3 jam (pivot per tanggal).
Schedule::command('sync:website')
    ->everyThreeHours()
    ->withoutOverlapping()
    ->runInBackground();

// Sinkronisasi percakapan TAKON SOBAT dari Mekari Qontak tiap 3 jam (pivot per tanggal).
Schedule::command('sync:takon')
    ->everyThreeHours()
    ->withoutOverlapping()
    ->runInBackground();

// Sinkronisasi statistik pengunjung website dari Google Analytics 4 tiap 3 jam.
Schedule::command('sync:ga')
    ->everyThreeHours()
    ->withoutOverlapping()
    ->runInBackground();
