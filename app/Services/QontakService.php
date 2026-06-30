<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Mekari Qontak Omnichannel (https://service-chat.qontak.com).
 *
 * Autentikasi Bearer token (config('services.qontak.token'), berlaku ~1 tahun).
 * Dipakai untuk menarik laporan percakapan TAKON SOBAT + kirim pesan WhatsApp.
 */
class QontakService
{
    protected string $baseUrl;

    protected ?string $token;

    public function __construct()
    {
        $this->baseUrl = (string) config('services.qontak.base_url', 'https://service-chat.qontak.com/api/open/v1');
        $this->token = config('services.qontak.token');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->token);
    }

    /**
     * Ambil jumlah room (percakapan) baru per tanggal pada rentang [awal, akhir].
     *
     * Endpoint reports/general/new-room-day mengelompokkan hasil per HARI-DALAM-
     * SEMINGGU, bukan per tanggal. Karena itu kueri dipanggil per tanggal lalu
     * dipilih bucket yang nama harinya cocok (mengabaikan bocoran tanggal tetangga
     * akibat batas zona waktu). $targetChannel mis. "wa_cloud" untuk Takon Sobat.
     *
     * @return array<int,array{tanggal:string,jumlah:int}> Baris harian terurut tanggal.
     */
    public function dailyNewRooms(Carbon $awal, Carbon $akhir, ?string $targetChannel = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Token Qontak belum dikonfigurasi (services.qontak.token).');
        }

        $rows = [];
        for ($date = $awal->copy()->startOfDay(); $date->lte($akhir); $date->addDay()) {
            $params = [
                'time_offsets' => 7,
                'start_date' => $date->toDateString(),
                'end_date' => $date->toDateString(),
            ];
            if ($targetChannel !== null && $targetChannel !== '') {
                $params['target_channel'] = $targetChannel;
            }

            $response = Http::withToken($this->token)
                ->timeout(30)
                ->retry(2, 1000)
                ->get($this->baseUrl.'/reports/general/new-room-day', $params);

            if ($response->failed()) {
                throw new RuntimeException("Permintaan Qontak gagal (HTTP {$response->status()}) untuk {$date->toDateString()}.");
            }

            $json = $response->json();
            if (! is_array($json) || ($json['status'] ?? null) !== 'success') {
                throw new RuntimeException('Respons Qontak tidak valid: '.json_encode($json));
            }

            // format('l') selalu nama hari Inggris (Monday..Sunday), cocok dengan respons API.
            $weekday = $date->format('l');
            $jumlah = collect($json['data'] ?? [])
                ->where('day', $weekday)
                ->sum('count');

            $rows[] = ['tanggal' => $date->toDateString(), 'jumlah' => (int) $jumlah];
        }

        return $rows;
    }

    /**
     * Kirim pesan WhatsApp (text atau file) ke sebuah room.
     *
     * @return array<string,mixed>
     */
    public function sendWhatsAppMessage(
        string $roomId,
        ?string $text = null,
        ?string $filePath = null,
        ?string $localId = null,
        ?string $createdAt = null
    ): array {
        $request = Http::withToken($this->token);

        if ($filePath && file_exists($filePath)) {
            $request->attach('file', fopen($filePath, 'r'), basename($filePath));
        }

        $data = array_filter([
            'room_id' => $roomId,
            'type' => $filePath ? 'file' : 'text',
            'text' => $text,
            'local_id' => $localId,
            'created_at' => $createdAt ?? now()->toIso8601String(),
        ], fn ($v) => ! is_null($v));

        return $request->asForm()
            ->post("{$this->baseUrl}/messages/whatsapp", $data)
            ->json();
    }

    /**
     * Tandai sebuah room sebagai resolved.
     *
     * @return array<string,mixed>
     */
    public function resolveRoom(string $roomId, string $agentId): array
    {
        return Http::withToken($this->token)
            ->asForm()
            ->put("{$this->baseUrl}/rooms/{$roomId}/resolve", ['agent_id' => $agentId])
            ->json();
    }

    /**
     * Hapus tag tertentu pada room.
     *
     * @return array<string,mixed>
     */
    public function deleteRoomTags(string $roomId, string $tag): array
    {
        return Http::withToken($this->token)
            ->delete("{$this->baseUrl}/rooms/{$roomId}/tags", ['tag' => $tag])
            ->json();
    }
}
