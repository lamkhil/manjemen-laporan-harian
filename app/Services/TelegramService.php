<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Telegram Bot API — mengirim dokumen (PDF laporan) & pesan ke grup/chat.
 * Token & chat tujuan dari config services.telegram.
 */
class TelegramService
{
    protected ?string $token;

    public function __construct()
    {
        $this->token = config('services.telegram.token');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->token);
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
