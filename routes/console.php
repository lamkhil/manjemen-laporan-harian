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

// Laporan PDF otomatis. Tiap saluran punya jadwalnya SENDIRI, diatur admin lewat
// UI masing-masing: menu WhatsApp (whatsapp_report_time / whatsapp_report_days)
// dan menu Telegram (telegram_report_time / telegram_report_days). Default tiap
// hari 16:30 WIB. Tiap Jumat otomatis menyertakan Rekap Semua mingguan.
try {
    $wa = app(\App\Services\WhatsappService::class);
    $waTime = $wa->reportTime();
    $waDays = $wa->reportDays();
} catch (\Throwable $e) {
    $waTime = \App\Services\WhatsappService::REPORT_TIME_DEFAULT;
    $waDays = [0, 1, 2, 3, 4, 5, 6];
}
try {
    $tg = app(\App\Services\TelegramService::class);
    $tgTime = $tg->reportTime();
    $tgDays = $tg->reportDays();
} catch (\Throwable $e) {
    $tgTime = \App\Services\TelegramService::REPORT_TIME_DEFAULT;
    $tgDays = [0, 1, 2, 3, 4, 5, 6];
}

Schedule::command('report:telegram', ['--channel=whatsapp'])
    ->timezone('Asia/Jakarta')
    ->days($waDays)
    ->dailyAt($waTime)
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('report:telegram', ['--channel=telegram'])
    ->timezone('Asia/Jakarta')
    ->days($tgDays)
    ->dailyAt($tgTime)
    ->withoutOverlapping()
    ->runInBackground();

// Pesan WhatsApp terjadwal (sekali/berulang) dievaluasi tiap menit (WIB).
Schedule::command('whatsapp:dispatch-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
