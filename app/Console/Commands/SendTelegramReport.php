<?php

namespace App\Console\Commands;

use App\Http\Controllers\ReportPdfController;
use App\Models\User;
use App\Services\TelegramService;
use App\Services\WhatsappService;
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
        {--channel=all : Saluran tujuan: telegram|whatsapp|all}
        {--chat= : Override chat_id Telegram tujuan}';

    protected $description = 'Kirim laporan PDF harian/mingguan ke grup Telegram &/atau WhatsApp';

    /** Rekap harian: method Download di ReportPdfController + label. */
    private const DAILY = [
        ['method' => 'rekapPengunjungOnlineDownload', 'label' => 'Rekap Pengunjung Online', 'slug' => 'pengunjung-online'],
        ['method' => 'rekapVerifikasiDownload', 'label' => 'Rekap Verifikasi Teknis', 'slug' => 'verifikasi-teknis'],
        ['method' => 'rekapPengunjungSppDownload', 'label' => 'Rekap Pengunjung SPP', 'slug' => 'pengunjung-spp'],
        ['method' => 'rekapKlinikInvestasiDownload', 'label' => 'Rekap Klinik Investasi', 'slug' => 'klinik-investasi'],
        ['method' => 'rekapPenanamanModalDownload', 'label' => 'Rekap Penanaman Modal', 'slug' => 'penanaman-modal'],
    ];

    public function handle(TelegramService $tg, ReportPdfController $pdf, WhatsappService $wa): int
    {
        $channel = strtolower((string) ($this->option('channel') ?: 'all'));

        // Rakit saluran aktif: diminta (channel) + terkonfigurasi + siap.
        $chatId = (string) ($this->option('chat') ?: config('services.telegram.report_chat_id', ''));
        $useTg = in_array($channel, ['all', 'telegram'], true) && $tg->isConfigured() && $chatId !== '';
        $useWa = in_array($channel, ['all', 'whatsapp'], true) && $wa->isReadyForReports() && $wa->isWorking();

        if (! $useTg && ! $useWa) {
            $this->error("Tidak ada saluran siap kirim (channel={$channel}). Cek Telegram / status & grup WhatsApp.");

            return self::FAILURE;
        }
        $this->info('Saluran aktif: '.implode(', ', array_filter([$useTg ? 'Telegram' : null, $useWa ? 'WhatsApp' : null])));

        $admin = User::where('role', 'admin')->orderBy('id')->first() ?? User::orderBy('id')->first();
        if (! $admin) {
            $this->error('Tidak ada user admin untuk konteks laporan.');

            return self::FAILURE;
        }

        $waGroups = $wa->reportGroupIds();

        // Kirim satu file ke semua saluran & semua grup aktif → [terkirim, gagal].
        $dispatch = function (string $file, string $label, string $sub) use ($tg, $wa, $useTg, $useWa, $chatId, $waGroups): array {
            $sent = 0;
            $failed = 0;
            if ($useTg) {
                try {
                    $tg->sendDocument($chatId, $file, "<b>{$label}</b>\n{$sub}", basename($file));
                    $sent++;
                } catch (Throwable $e) {
                    $this->error("Telegram gagal {$label}: ".$e->getMessage());
                    $failed++;
                }
            }
            if ($useWa) {
                foreach ($waGroups as $g) {
                    try {
                        $wa->sendDocument($g, $file, "*{$label}*\n{$sub}", basename($file));
                        $sent++;
                    } catch (Throwable $e) {
                        $this->error("WhatsApp gagal {$label} ({$g}): ".$e->getMessage());
                        $failed++;
                    }
                }
            }

            return [$sent, $failed];
        };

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
                    $file = $this->buildPdf($pdf, $admin, $r['method'], ['from' => $tgl, 'to' => $tgl], "{$r['slug']}-{$tgl}.pdf");
                } catch (Throwable $e) {
                    $this->error("Gagal buat PDF {$r['label']}: ".$e->getMessage());
                    $failed++;

                    continue;
                }
                [$s, $f] = $dispatch($file, $r['label'], "Tanggal: {$tglLabel}");
                @unlink($file);
                $sent += $s;
                $failed += $f;
                if ($s > 0) {
                    $this->info("Terkirim: {$r['label']}");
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
                [$s, $f] = $dispatch($file, 'Rekap Semua (Mingguan)', "Periode: {$periode}");
                @unlink($file);
                $sent += $s;
                $failed += $f;
                if ($s > 0) {
                    $this->info('Terkirim: Rekap Semua (Mingguan)');
                }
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
