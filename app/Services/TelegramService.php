<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Telegram Bot API — mengirim dokumen (PDF laporan) & pesan ke grup/chat.
 * Token & chat tujuan dari config services.telegram.
 *
 * Jadwal laporan otomatis (jam + hari) disimpan runtime di tabel settings dan
 * BERDIRI SENDIRI, terpisah dari jadwal WhatsApp — lihat REPORT_TIME_KEY.
 */
class TelegramService
{
    // Jadwal laporan otomatis Telegram. Sengaja memakai key sendiri agar jamnya
    // bisa berbeda dari WhatsApp (dulu keduanya menumpang whatsapp_report_*).
    public const REPORT_TIME_KEY = 'telegram_report_time';

    public const REPORT_DAYS_KEY = 'telegram_report_days';

    public const REPORT_TIME_DEFAULT = '16:30';

    protected ?string $token;

    public function __construct()
    {
        $this->token = config('services.telegram.token');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->token);
    }

    /** Chat/grup tujuan laporan (dari .env TELEGRAM_REPORT_CHAT_ID). */
    public function reportChatId(): string
    {
        return (string) config('services.telegram.report_chat_id', '');
    }

    /** Siap kirim laporan bila token & chat tujuan terisi. */
    public function isReadyForReports(): bool
    {
        return $this->isConfigured() && $this->reportChatId() !== '';
    }

    /**
     * Jam kirim laporan otomatis, "HH:MM" WIB.
     *
     * Bila key Telegram belum pernah disimpan, dipakai nilai jadwal WhatsApp
     * yang lama supaya instalasi yang sudah berjalan tidak berubah jamnya
     * begitu pemisahan ini dirilis.
     */
    public function reportTime(): string
    {
        $t = Setting::get(self::REPORT_TIME_KEY);
        if ($t === null) {
            $t = Setting::get(WhatsappService::REPORT_TIME_KEY, self::REPORT_TIME_DEFAULT);
        }
        $t = (string) $t;

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) ? $t : self::REPORT_TIME_DEFAULT;
    }

    /**
     * Hari kirim laporan otomatis: array int 0=Min..6=Sab. Default tiap hari.
     * Sama seperti reportTime(), warisi jadwal WhatsApp bila belum pernah diatur.
     *
     * @return array<int,int>
     */
    public function reportDays(): array
    {
        $days = Setting::get(self::REPORT_DAYS_KEY);
        if ($days === null) {
            $days = Setting::get(WhatsappService::REPORT_DAYS_KEY);
        }
        if (! is_array($days) || $days === []) {
            return [0, 1, 2, 3, 4, 5, 6];
        }
        $clean = $this->normalizeDays($days);

        return $clean !== [] ? $clean : [0, 1, 2, 3, 4, 5, 6];
    }

    /**
     * Simpan jadwal laporan otomatis Telegram (jam + hari).
     *
     * @param  array<int,int|string>  $days
     */
    public function setReportSchedule(string $time, array $days): void
    {
        $time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) ? $time : self::REPORT_TIME_DEFAULT;
        Setting::put(self::REPORT_TIME_KEY, $time);
        Setting::put(self::REPORT_DAYS_KEY, $this->normalizeDays($days));
    }

    /**
     * @param  array<int,int|string>  $days
     * @return array<int,int>
     */
    private function normalizeDays(array $days): array
    {
        $clean = array_values(array_unique(array_filter(
            array_map('intval', $days),
            fn ($d) => $d >= 0 && $d <= 6
        )));
        sort($clean);

        return $clean;
    }

    private function base(): string
    {
        return 'https://api.telegram.org/bot'.$this->token;
    }

    private function http(): PendingRequest
    {
        return Http::timeout(120)->retry(2, 2000);
    }

    /**
     * Kirim file (PDF) ke chat. $document boleh path lokal atau isi biner.
     *
     * @return array<string,mixed>
     */
    public function sendDocument(string $chatId, string $filePath, ?string $caption = null, ?string $filename = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Token Telegram belum dikonfigurasi (services.telegram.token).');
        }
        if (! is_file($filePath)) {
            throw new RuntimeException("File tidak ditemukan: {$filePath}");
        }

        $request = $this->http()
            ->attach('document', fopen($filePath, 'rb'), $filename ?: basename($filePath));

        $payload = ['chat_id' => $chatId];
        if ($caption !== null && $caption !== '') {
            $payload['caption'] = mb_substr($caption, 0, 1024);
            $payload['parse_mode'] = 'HTML';
        }

        $response = $request->post($this->base().'/sendDocument', $payload);

        $json = $response->json();
        if (! $response->ok() || ! ($json['ok'] ?? false)) {
            throw new RuntimeException('Telegram sendDocument gagal: '.$response->body());
        }

        return $json;
    }

    /**
     * Kirim pesan teks ke chat.
     *
     * @return array<string,mixed>
     */
    public function sendMessage(string $chatId, string $text): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Token Telegram belum dikonfigurasi (services.telegram.token).');
        }

        $response = $this->http()->asForm()->post($this->base().'/sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ]);

        $json = $response->json();
        if (! $response->ok() || ! ($json['ok'] ?? false)) {
            throw new RuntimeException('Telegram sendMessage gagal: '.$response->body());
        }

        return $json;
    }
}
