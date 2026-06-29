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
