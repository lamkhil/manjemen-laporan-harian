<?php

namespace App\Console\Commands;

use App\Http\Controllers\ReportPdfController;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Kirim laporan PDF otomatis ke grup Telegram.
 *
 *  - HARIAN (dijadwalkan 16:30 WIB): beberapa file rekap hari ini — Pengunjung
 *    Online, Verifikasi Teknis, Pengunjung SPP, Klinik Investasi, Penanaman Modal.
 *  - MINGGUAN (tiap Jumat, atau --weekly): tambah "Rekap Semua" periode Senin–Jumat.
 *
 * PDF dihasilkan dengan memanggil method Download di ReportPdfController memakai
 * Request ber-user admin (agar payload yang membaca $request->user() tetap jalan).
 */
class SendTelegramReport extends Command
{
    protected $signature = 'report:telegram
        {--date= : Tanggal laporan YYYY-MM-DD (default: hari ini WIB)}
        {--weekly : Paksa sertakan Rekap Semua mingguan}
        {--weekly-only : Hanya kirim Rekap Semua mingguan (tanpa file harian)}
        {--from= : Awal periode mingguan YYYY-MM-DD (default: Senin minggu ini)}
        {--to= : Akhir periode mingguan YYYY-MM-DD (default: tanggal laporan)}
        {--daily-only : Hanya kirim file harian (tanpa mingguan)}
        {--chat= : Override chat_id tujuan}';

    protected $description = 'Kirim laporan PDF harian/mingguan ke grup Telegram';

    /** Rekap harian: method Download di ReportPdfController + label. */
    private const DAILY = [
        ['method' => 'rekapPengunjungOnlineDownload', 'label' => 'Rekap Pengunjung Online', 'slug' => 'pengunjung-online'],
        ['method' => 'rekapVerifikasiDownload', 'label' => 'Rekap Verifikasi Teknis', 'slug' => 'verifikasi-teknis'],
        ['method' => 'rekapPengunjungSppDownload', 'label' => 'Rekap Pengunjung SPP', 'slug' => 'pengunjung-spp'],
        ['method' => 'rekapKlinikInvestasiDownload', 'label' => 'Rekap Klinik Investasi', 'slug' => 'klinik-investasi'],
        ['method' => 'rekapPenanamanModalDownload', 'label' => 'Rekap Penanaman Modal', 'slug' => 'penanaman-modal'],
    ];

    public function handle(TelegramService $tg, ReportPdfController $pdf): int
    {
        if (! $tg->isConfigured()) {
            $this->error('Token Telegram belum diisi (TELEGRAM_BOT_TOKEN).');

            return self::FAILURE;
        }
        $chatId = (string) ($this->option('chat') ?: config('services.telegram.report_chat_id', ''));
        if ($chatId === '') {
            $this->error('Chat tujuan belum diisi (TELEGRAM_REPORT_CHAT_ID).');

            return self::FAILURE;
        }

        $admin = User::where('role', 'admin')->orderBy('id')->first() ?? User::orderBy('id')->first();
        if (! $admin) {
            $this->error('Tidak ada user admin untuk konteks laporan.');

            return self::FAILURE;
        }

        $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::now('Asia/Jakarta');
        $date = $date->startOfDay();
        $tgl = $date->toDateString();
        $tglLabel = $this->tanggalIndo($date);

        $sent = 0;
        $failed = 0;

        $weeklyOnly = (bool) $this->option('weekly-only');

        if (! $weeklyOnly) {
            foreach (self::DAILY as $r) {
                try {
                    $file = $this->buildPdf($pdf, $admin, $r['method'], ['from' => $tgl, 'to' => $tgl, 'collage' => 0], "{$r['slug']}-{$tgl}.pdf");
                    $tg->sendDocument($chatId, $file, "<b>{$r['label']}</b>\nTanggal: {$tglLabel}", basename($file));
                    @unlink($file);
                    $this->info("Terkirim: {$r['label']}");
                    $sent++;
                } catch (Throwable $e) {
                    $this->error("Gagal {$r['label']}: ".$e->getMessage());
                    $failed++;
                }
            }
        }

        // Mingguan: --weekly-only, atau (tanpa --daily-only) tiap Jumat / --weekly.
        if ($weeklyOnly || (! $this->option('daily-only') && ($this->option('weekly') || $date->isFriday()))) {
            $from = $this->option('from') ? Carbon::parse($this->option('from'))->startOfDay() : $date->copy()->startOfWeek(Carbon::MONDAY);
            $to = $this->option('to') ? Carbon::parse($this->option('to'))->startOfDay() : $date;
            $tglW = $to->toDateString();
            $periode = $this->tanggalIndo($from).' s.d. '.$this->tanggalIndo($to);
            try {
                $file = $this->buildPdf($pdf, $admin, 'rekapSemuaDownload',
                    ['from' => $from->toDateString(), 'to' => $tglW], "rekap-semua-{$from->toDateString()}-sd-{$tglW}.pdf");
                $tg->sendDocument($chatId, $file, "<b>Rekap Semua (Mingguan)</b>\nPeriode: {$periode}", basename($file));
                @unlink($file);
                $this->info('Terkirim: Rekap Semua (Mingguan)');
                $sent++;
            } catch (Throwable $e) {
                $this->error('Gagal Rekap Semua: '.$e->getMessage());
                $failed++;
            }
        }

        $this->info("Selesai. Terkirim: {$sent}, gagal: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Hasilkan PDF ke file temp dengan memanggil method Download memakai Request ber-user. */
    private function buildPdf(ReportPdfController $pdf, User $admin, string $method, array $params, string $filename): string
    {
        $request = Request::create('/', 'GET', $params);
        $request->setUserResolver(fn () => $admin);

        $response = $pdf->{$method}($request);
        $bytes = $response->getContent();
        if (! is_string($bytes) || $bytes === '') {
            throw new \RuntimeException('PDF kosong.');
        }

        $tmp = storage_path('app/tmp/telegram/'.$filename);
        @mkdir(dirname($tmp), 0775, true);
        file_put_contents($tmp, $bytes);

        return $tmp;
    }

    private function tanggalIndo(Carbon $d): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $d->day.' '.($bulan[$d->month] ?? $d->format('F')).' '.$d->year;
    }
}
