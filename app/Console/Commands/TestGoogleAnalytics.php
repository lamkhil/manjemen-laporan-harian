<?php

namespace App\Console\Commands;

use App\Services\GoogleAnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Uji koneksi GA4 Data API: tampilkan metrik (default totalUsers) per tanggal
 * untuk sebuah property. Dipakai untuk memverifikasi kredensial & Property ID
 * sebelum menyambungkan ke laporan harian.
 */
class TestGoogleAnalytics extends Command
{
    protected $signature = 'ga:test
        {property : Property ID GA4 (angka)}
        {--awal= : Tanggal awal YYYY-MM-DD (default: 7 hari lalu)}
        {--akhir= : Tanggal akhir YYYY-MM-DD (default: hari ini)}
        {--metric=totalUsers : Metrik GA4 (mis. totalUsers, activeUsers, sessions)}';

    protected $description = 'Uji koneksi GA4 Data API: tampilkan metrik per tanggal untuk sebuah property';

    public function handle(GoogleAnalyticsService $ga): int
    {
        if (! $ga->isConfigured()) {
            $this->error('Kredensial GA belum ada. Taruh JSON service account di storage/app/google/ga-service-account.json atau set GA_CREDENTIALS.');

            return self::FAILURE;
        }

        $awal = $this->option('awal') ? Carbon::parse($this->option('awal')) : Carbon::today()->subDays(7);
        $akhir = $this->option('akhir') ? Carbon::parse($this->option('akhir')) : Carbon::today();
        $property = (string) $this->argument('property');
        $metric = (string) $this->option('metric');

        $this->info("GA4 property {$property} — {$metric} {$awal->toDateString()} s.d. {$akhir->toDateString()}");

        try {
            $rows = $ga->report($property, $awal, $akhir, $metric);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (empty($rows)) {
            $this->warn('Tidak ada data pada rentang ini.');

            return self::SUCCESS;
        }

        $total = 0;
        foreach ($rows as $tgl => $val) {
            $this->line(sprintf('%s : %d', $tgl, $val));
            $total += $val;
        }
        $this->info("Total {$metric}: {$total}");

        return self::SUCCESS;
    }
}
