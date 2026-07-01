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
     * Rekap percakapan terbaru per tanggal, dikelompokkan menurut TAG TERAKHIR
     * tiap room (1 room = 1 layanan). Dipakai untuk menyusun rincian notes
     * Takon Sobat. Paginasi cursor dari yang terbaru; berhenti saat cursor habis
     * atau sudah melewati $maxPages (hanya menjangkau beberapa hari terakhir).
     *
     * @return array<string,array{breakdown:array<string,int>,untagged:int,total:int}>
     *         Key = tanggal Y-m-d (UTC, sama seperti created_at API & DB attendance).
     */
    public function recentRoomsByDateLastTag(?string $targetChannel = 'wa_cloud', int $maxPages = 10): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $byDate = [];
        $seen = [];
        $cursor = null;

        for ($page = 0; $page < $maxPages; $page++) {
            $params = ['limit' => 100];
            if ($targetChannel) {
                $params['channel'] = $targetChannel;
            }
            if ($cursor) {
                $params['cursor'] = $cursor;
            }

            $response = Http::withToken($this->token)->timeout(45)->retry(2, 1000)
                ->get($this->baseUrl.'/rooms', $params);
            if ($response->failed()) {
                break;
            }

            $json = $response->json();
            $rooms = $json['data'] ?? [];
            if (empty($rooms)) {
                break;
            }

            foreach ($rooms as $room) {
                $id = $room['id'] ?? null;
                if ($id === null || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;

                $date = substr((string) ($room['created_at'] ?? ''), 0, 10);
                if ($date === '') {
                    continue;
                }
                $byDate[$date] ??= ['breakdown' => [], 'untagged' => 0, 'total' => 0];
                $byDate[$date]['total']++;

                $tags = $room['tags'] ?? [];
                if (empty($tags)) {
                    $byDate[$date]['untagged']++;

                    continue;
                }
                $last = end($tags);
                $slug = is_array($last) ? ($last['name'] ?? json_encode($last)) : (string) $last;
                $byDate[$date]['breakdown'][$slug] = ($byDate[$date]['breakdown'][$slug] ?? 0) + 1;
            }

            $next = $json['meta']['pagination']['cursor']['next'] ?? null;
            if ($next === null || $next === $cursor) {
                break;
            }
            $cursor = $next;
        }

        // urutkan breakdown tiap tanggal dari terbanyak
        foreach ($byDate as &$d) {
            arsort($d['breakdown']);
        }

        return $byDate;
    }

    /**
     * Rekap percakapan AKTIF per tanggal dengan model "span": tiap room dihitung
     * +1 pada SETIAP hari sejak created_at s/d last_activity_at (inklusif). Karena
     * resolved_at tak pernah diisi di instansi ini, last_activity_at (pesan terakhir)
     * dipakai sebagai penanda akhir percakapan.
     *
     * Enumerasi penuh via paginasi OFFSET (bukan cursor — cursor /rooms bergerak per
     * timestamp aktivitas dan berdedup berat). Halaman /rooms terurut last_activity
     * menurun, jadi begitu satu halaman seluruhnya beraktivitas < $awal, sisanya pasti
     * lebih lama → berhenti (hemat panggilan untuk rentang pendek).
     *
     * Breakdown per layanan (tag terakhir tiap room) ikut disebar ke tiap hari aktif
     * agar totalnya konsisten dengan jumlah. $channel mis. "wa_cloud" (Takon Sobat).
     *
     * @return array<string,array{breakdown:array<string,int>,untagged:int,total:int}>
     *         Key = tanggal Y-m-d (UTC, selaras created_at API).
     */
    public function activeRoomsByDate(Carbon $awal, Carbon $akhir, ?string $channel = 'wa_cloud', int $maxPages = 200): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $awalDate = $awal->copy()->startOfDay();
        $akhirDate = $akhir->copy()->startOfDay();
        $byDate = [];

        for ($offset = 1; $offset <= $maxPages; $offset++) {
            $params = ['limit' => 100, 'offset' => $offset];
            if ($channel) {
                $params['channel'] = $channel;
            }

            $response = Http::withToken($this->token)->timeout(60)->retry(3, 800)
                ->get($this->baseUrl.'/rooms', $params);
            if ($response->failed()) {
                break;
            }

            $rooms = $response->json('data') ?? [];
            if (empty($rooms)) {
                break;
            }

            $pageMaxLast = null; // last_activity terbesar di halaman (untuk early-stop)
            foreach ($rooms as $room) {
                $createdRaw = $room['created_at'] ?? null;
                if (! $createdRaw) {
                    continue;
                }
                $lastRaw = $room['last_activity_at'] ?? $room['last_message_at'] ?? $createdRaw;

                try {
                    $start = Carbon::parse($createdRaw)->startOfDay();
                    $end = Carbon::parse($lastRaw ?: $createdRaw)->startOfDay();
                } catch (\Throwable $e) {
                    continue;
                }
                if ($end->lt($start)) {
                    $end = $start->copy();
                }
                if ($pageMaxLast === null || $end->gt($pageMaxLast)) {
                    $pageMaxLast = $end->copy();
                }

                // Potong span ke irisan [awal, akhir].
                $spanStart = $start->lt($awalDate) ? $awalDate->copy() : $start;
                $spanEnd = $end->gt($akhirDate) ? $akhirDate->copy() : $end;
                if ($spanStart->gt($spanEnd)) {
                    continue; // percakapan tak menyentuh rentang
                }

                $tags = $room['tags'] ?? [];
                $slug = null;
                if (! empty($tags)) {
                    $last = end($tags);
                    $slug = is_array($last) ? ($last['name'] ?? json_encode($last)) : (string) $last;
                }

                for ($d = $spanStart->copy(); $d->lte($spanEnd); $d->addDay()) {
                    $key = $d->toDateString();
                    $byDate[$key] ??= ['breakdown' => [], 'untagged' => 0, 'total' => 0];
                    $byDate[$key]['total']++;
                    if ($slug === null) {
                        $byDate[$key]['untagged']++;
                    } else {
                        $byDate[$key]['breakdown'][$slug] = ($byDate[$key]['breakdown'][$slug] ?? 0) + 1;
                    }
                }
            }

            // Seluruh halaman ini sudah beraktivitas sebelum $awal → hentikan.
            if ($pageMaxLast !== null && $pageMaxLast->lt($awalDate)) {
                break;
            }
            if (count($rooms) < 100) {
                break;
            }
        }

        foreach ($byDate as &$d) {
            arsort($d['breakdown']);
        }

        return $byDate;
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
