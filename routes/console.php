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

// Laporan PDF otomatis ke grup Telegram/WhatsApp. Jam & hari dapat diatur admin
// lewat UI WhatsApp (setting whatsapp_report_time / whatsapp_report_days); default
// tiap hari 16:30 WIB. Tiap Jumat otomatis menyertakan Rekap Semua mingguan.
try {
    $wa = app(\App\Services\WhatsappService::class);
    $reportTime = $wa->reportTime();
    $reportDays = $wa->reportDays();
} catch (\Throwable $e) {
    $reportTime = \App\Services\WhatsappService::REPORT_TIME_DEFAULT;
    $reportDays = [0, 1, 2, 3, 4, 5, 6];
}
Schedule::command('report:telegram')
    ->timezone('Asia/Jakarta')
    ->days($reportDays)
    ->dailyAt($reportTime)
    ->withoutOverlapping()
    ->runInBackground();

// Pesan WhatsApp terjadwal (sekali/berulang) dievaluasi tiap menit (WIB).
Schedule::command('whatsapp:dispatch-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
