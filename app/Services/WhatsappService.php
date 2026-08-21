<?php

namespace App\Services;

use App\Models\ScheduledMessage;
use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Klien WhatsApp via WAHA (self-hosted, engine NOWEB/Baileys) — kirim dokumen
 * (PDF laporan) & pesan ke grup, plus manajemen sesi (scan QR, status, daftar
 * grup) yang dikendalikan dari dalam aplikasi.
 *
 * Koneksi (url/api_key/session) dari config services.whatsapp. Grup tujuan
 * laporan disimpan runtime di tabel settings (key: whatsapp_group_id/name).
 */
class WhatsappService
{
    protected string $url;

    protected ?string $apiKey;

    protected string $session;

    // Multi grup tujuan laporan: [{id,name}, ...]
    public const REPORT_GROUPS_KEY = 'whatsapp_report_groups';

    // Legacy (grup tunggal) — dipakai untuk migrasi mundur.
    public const GROUP_ID_KEY = 'whatsapp_group_id';

    public const GROUP_NAME_KEY = 'whatsapp_group_name';

    // Jadwal laporan otomatis: jam "HH:MM" WIB + hari (0=Min..6=Sab).
    public const REPORT_TIME_KEY = 'whatsapp_report_time';

    public const REPORT_DAYS_KEY = 'whatsapp_report_days';

    public const REPORT_TIME_DEFAULT = '16:30';

    public function __construct()
    {
        $this->url = rtrim((string) config('services.whatsapp.url'), '/');
        $this->apiKey = config('services.whatsapp.api_key');
        $this->session = (string) config('services.whatsapp.session', 'default');
    }

    public function isConfigured(): bool
    {
        return $this->url !== '' && ! empty($this->apiKey);
    }

    public function session(): string
    {
        return $this->session;
    }

    private function http(int $timeout = 120): PendingRequest
    {
        return Http::baseUrl($this->url)
            ->withHeaders(['X-Api-Key' => (string) $this->apiKey])
            ->timeout($timeout)
            ->acceptJson();
    }

    private function ensure(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('WhatsApp (WAHA) belum dikonfigurasi (services.whatsapp).');
        }
    }

    /** Status sesi: STARTING | SCAN_QR_CODE | WORKING | FAILED | STOPPED. */
    public function status(): array
    {
        $this->ensure();
        $res = $this->http(30)->get("/api/sessions/{$this->session}");
        if ($res->status() === 404) {
            return ['name' => $this->session, 'status' => 'STOPPED', 'me' => null];
        }
        if (! $res->ok()) {
            throw new RuntimeException('WAHA status gagal: '.$res->body());
        }

        return $res->json();
    }

    public function isWorking(): bool
    {
        try {
            return ($this->status()['status'] ?? null) === 'WORKING';
        } catch (\Throwable) {
            return false;
        }
    }

    /** Config wajib agar daftar grup/chat tersinkron (NOWEB store + full sync). */
    private function sessionConfig(): array
    {
        return ['noweb' => ['store' => ['enabled' => true, 'fullSync' => true]]];
    }

    /** Mulai/aktifkan sesi. Buat bila belum ada (dengan config store), start bila sudah ada. */
    public function start(): array
    {
        $this->ensure();
        $res = $this->http(30)->post('/api/sessions', [
            'name' => $this->session,
            'start' => true,
            'config' => $this->sessionConfig(),
        ]);
        if ($res->status() === 422 || $res->status() === 409) {
            // Sesi sudah ada → pastikan config store lalu start.
            $this->ensureStoreConfig();
            $this->http(30)->post("/api/sessions/{$this->session}/start");

            return $this->status();
        }
        if (! $res->ok()) {
            throw new RuntimeException('WAHA start gagal: '.$res->body());
        }

        return $res->json();
    }

    /** Set config store bila sesi yang ada belum mengaktifkannya. */
    public function ensureStoreConfig(): void
    {
        $this->ensure();
        try {
            $cfg = $this->status()['config'] ?? [];
            if (($cfg['noweb']['store']['enabled'] ?? false) === true) {
                return;
            }
        } catch (\Throwable) {
            // lanjut set config
        }
        $this->http(30)->put("/api/sessions/{$this->session}", ['config' => $this->sessionConfig()]);
    }

    public function stop(): void
    {
        $this->ensure();
        $this->http(30)->post("/api/sessions/{$this->session}/stop");
    }

    /** Stop lalu start — untuk memulihkan sesi FAILED agar QR baru muncul. */
    public function restart(): array
    {
        $this->ensure();
        try {
            $this->stop();
        } catch (\Throwable) {
            // abaikan bila belum jalan
        }
        usleep(700000);

        return $this->start();
    }

    /** Putuskan tautan perangkat (perlu scan ulang untuk konek lagi). */
    public function logout(): void
    {
        $this->ensure();
        $this->http(30)->post("/api/sessions/{$this->session}/logout");
    }

    /**
     * Siapkan sesi agar QR baru terbit — dipakai saat status FAILED.
     *
     * Sesi FAILED tetap menyimpan kredensial perangkat lama. stop+start hanya
     * mengulang login dengan kredensial yang sama itu, jadi bila WhatsApp sudah
     * menolaknya sesi langsung FAILED lagi: status tak pernah sampai
     * SCAN_QR_CODE dan endpoint QR balas 422 setelah menunggu 10 detik.
     *
     * Urutannya bertahap agar kredensial tidak dibuang percuma: coba stop+start
     * dulu (FAILED bisa sekadar gangguan jaringan sesaat), baru logout bila
     * memang tetap gagal.
     */
    public function relink(int $waitSeconds = 20): array
    {
        $this->ensure();

        try {
            $this->restart();
        } catch (\Throwable) {
            // abaikan — tetap lanjut ke logout di bawah
        }
        $s = $this->waitForScannable(6);
        if (in_array($s['status'] ?? '', ['SCAN_QR_CODE', 'WORKING'], true)) {
            return $s;
        }

        // Masih gagal → kredensial lama ditolak WhatsApp, buang lalu start ulang.
        try {
            $this->logout();
        } catch (\Throwable) {
            // abaikan bila sesi belum pernah tertaut
        }
        $this->start();

        return $this->waitForScannable($waitSeconds);
    }

    /** Tunggu sampai sesi bisa discan (SCAN_QR_CODE) atau sudah WORKING. */
    private function waitForScannable(int $seconds): array
    {
        $deadline = microtime(true) + $seconds;
        $s = ['status' => 'STOPPED'];

        do {
            $s = $this->status();
            if (in_array($s['status'] ?? '', ['SCAN_QR_CODE', 'WORKING'], true)) {
                return $s;
            }
            usleep(700000);
        } while (microtime(true) < $deadline);

        return $s;
    }

    /** QR code (PNG biner) untuk di-scan. Null bila status bukan SCAN_QR_CODE. */
    public function qrPng(): ?string
    {
        $this->ensure();
        // JANGAN acceptJson: dengan Accept: application/json WAHA balas base64
        // JSON, bukan PNG. Minta biner eksplisit.
        $res = Http::baseUrl($this->url)
            ->withHeaders(['X-Api-Key' => (string) $this->apiKey, 'Accept' => 'image/png'])
            ->timeout(30)
            ->get("/api/{$this->session}/auth/qr", ['format' => 'image']);
        if (! $res->ok()) {
            return null;
        }
        $body = $res->body();
        // Jaga-jaga bila tetap JSON {mimetype, data(base64)}.
        if (str_starts_with($body, '{')) {
            $j = json_decode($body, true);

            return isset($j['data']) ? (base64_decode($j['data']) ?: null) : null;
        }

        return $body !== '' ? $body : null;
    }

    /**
     * Daftar grup WhatsApp (butuh status WORKING). Dinormalkan ke {id, name}.
     *
     * @return array<int,array{id:string,name:string}>
     */
    public function groups(): array
    {
        $this->ensure();

        $out = [];

        // Sumber 1: endpoint groups (butuh store tersinkron).
        $res = $this->http(60)->get("/api/{$this->session}/groups", ['limit' => 500]);
        if ($res->ok()) {
            $raw = $res->json();
            $list = $raw['groups'] ?? $raw['data'] ?? (is_array($raw) ? $raw : []);
            foreach ((array) $list as $g) {
                $id = $this->normalizeId($g['id'] ?? null);
                if (! $id) {
                    continue;
                }
                $name = $g['name'] ?? $g['subject'] ?? ($g['groupMetadata']['subject'] ?? null) ?? $id;
                $out[$id] = ['id' => $id, 'name' => (string) $name];
            }
        }

        // Sumber 2 (fallback): chat overview — tangkap grup (@g.us) yang sudah
        // ada aktivitasnya walau store belum full-sync history.
        try {
            $ov = $this->http(45)->get("/api/{$this->session}/chats/overview", ['limit' => 200]);
            if ($ov->ok()) {
                foreach ((array) $ov->json() as $c) {
                    $id = $this->normalizeId($c['id'] ?? null);
                    if (! $id || ! str_ends_with($id, '@g.us') || isset($out[$id])) {
                        continue;
                    }
                    $name = $c['name'] ?? $c['subject'] ?? $id;
                    $out[$id] = ['id' => $id, 'name' => (string) $name];
                }
            }
        } catch (\Throwable) {
            // abaikan; sumber 1 sudah cukup bila store sinkron
        }

        $out = array_values($out);
        usort($out, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $out;
    }

    /**
     * Daftar kontak tersimpan (@c.us) dinormalkan ke {id, name}. Hanya kontak
     * yang punya nama (my contact) agar tak banjir nomor asing.
     *
     * @return array<int,array{id:string,name:string}>
     */
    public function contacts(int $limit = 1000): array
    {
        $this->ensure();
        $res = $this->http(60)->get("/api/{$this->session}/contacts", ['limit' => $limit]);
        if (! $res->ok()) {
            return [];
        }
        $raw = $res->json();
        $list = $raw['contacts'] ?? $raw['data'] ?? (is_array($raw) ? $raw : []);

        $out = [];
        foreach ((array) $list as $c) {
            $id = $this->normalizeId($c['id'] ?? null);
            if (! $id || ! str_ends_with($id, '@c.us') || ! empty($c['isMe'])) {
                continue;
            }
            $name = $c['name'] ?? $c['pushname'] ?? $c['shortName'] ?? null;
            // Utamakan kontak tersimpan (my contact / bernama).
            $saved = $c['isMyContact'] ?? ($name !== null && $name !== '');
            if (! $saved) {
                continue;
            }
            $out[$id] = ['id' => $id, 'name' => (string) ($name ?: preg_replace('/@c\.us$/', '', $id))];
        }
        $out = array_values($out);
        usort($out, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $out;
    }

    /** Id grup bisa string "x@g.us" atau objek {_serialized|user,server}. */
    private function normalizeId(mixed $id): ?string
    {
        if (is_string($id)) {
            return $id;
        }
        if (is_array($id)) {
            if (! empty($id['_serialized'])) {
                return (string) $id['_serialized'];
            }
            if (! empty($id['user']) && ! empty($id['server'])) {
                return $id['user'].'@'.$id['server'];
            }
        }

        return null;
    }

    /**
     * Daftar grup tujuan laporan: [{id,name}, ...]. Kalau belum diset, jatuh
     * balik ke grup tunggal legacy agar konfigurasi lama tetap jalan.
     *
     * @return array<int,array{id:string,name:string}>
     */
    public function reportGroups(): array
    {
        $groups = Setting::get(self::REPORT_GROUPS_KEY);
        if (is_array($groups) && $groups !== []) {
            return array_values(array_filter(array_map(function ($g) {
                $id = is_array($g) ? ($g['id'] ?? null) : null;

                return $id ? ['id' => (string) $id, 'name' => (string) ($g['name'] ?? $id)] : null;
            }, $groups)));
        }

        // Legacy: grup tunggal.
        $legacy = Setting::get(self::GROUP_ID_KEY);
        if ($legacy) {
            return [['id' => (string) $legacy, 'name' => (string) (Setting::get(self::GROUP_NAME_KEY) ?: $legacy)]];
        }

        return [];
    }

    /** @return array<int,string> */
    public function reportGroupIds(): array
    {
        return array_map(fn ($g) => $g['id'], $this->reportGroups());
    }

    /** Grup tujuan default (grup laporan pertama) — dipakai pesan terjadwal tanpa grup. */
    public function defaultGroupId(): ?string
    {
        return $this->reportGroups()[0]['id'] ?? null;
    }

    /** @param array<int,array{id:string,name:string}> $groups */
    public function setReportGroups(array $groups): void
    {
        $clean = [];
        foreach ($groups as $g) {
            $id = is_array($g) ? ($g['id'] ?? null) : null;
            if (! $id) {
                continue;
            }
            $clean[(string) $id] = ['id' => (string) $id, 'name' => (string) ($g['name'] ?? $id)];
        }
        $clean = array_values($clean);
        Setting::put(self::REPORT_GROUPS_KEY, $clean);

        // Sinkron legacy (grup pertama) demi kompatibilitas.
        Setting::put(self::GROUP_ID_KEY, $clean[0]['id'] ?? null);
        Setting::put(self::GROUP_NAME_KEY, $clean[0]['name'] ?? null);
    }

    /** Jam kirim laporan otomatis "HH:MM" (WIB). Default 16:30. */
    public function reportTime(): string
    {
        $t = (string) Setting::get(self::REPORT_TIME_KEY, self::REPORT_TIME_DEFAULT);

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) ? $t : self::REPORT_TIME_DEFAULT;
    }

    /**
     * Hari kirim laporan otomatis: array int 0=Min..6=Sab. Default tiap hari
     * (perilaku lama harian). Selalu terurut & unik.
     *
     * @return array<int,int>
     */
    public function reportDays(): array
    {
        $days = Setting::get(self::REPORT_DAYS_KEY);
        if (! is_array($days) || $days === []) {
            return [0, 1, 2, 3, 4, 5, 6];
        }
        $clean = array_values(array_unique(array_filter(
            array_map('intval', $days),
            fn ($d) => $d >= 0 && $d <= 6
        )));
        sort($clean);

        return $clean !== [] ? $clean : [0, 1, 2, 3, 4, 5, 6];
    }

    /**
     * Simpan jadwal laporan otomatis (jam + hari). Nilai divalidasi/dinormalkan
     * oleh reportTime()/reportDays() saat dibaca kembali.
     *
     * @param  array<int,int|string>  $days
     */
    public function setReportSchedule(string $time, array $days): void
    {
        $time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) ? $time : self::REPORT_TIME_DEFAULT;
        $clean = array_values(array_unique(array_filter(
            array_map('intval', $days),
            fn ($d) => $d >= 0 && $d <= 6
        )));
        sort($clean);
        Setting::put(self::REPORT_TIME_KEY, $time);
        Setting::put(self::REPORT_DAYS_KEY, $clean);
    }

    /** Siap kirim laporan bila terkonfigurasi & minimal 1 grup dipilih. */
    public function isReadyForReports(): bool
    {
        return $this->isConfigured() && $this->reportGroups() !== [];
    }

    /**
     * Kirim file (PDF) ke chat/grup via WAHA /api/sendFile (base64).
     *
     * @return array<string,mixed>
     */
    public function sendDocument(string $chatId, string $filePath, ?string $caption = null, ?string $filename = null): array
    {
        $this->ensure();
        if (! is_file($filePath)) {
            throw new RuntimeException("File tidak ditemukan: {$filePath}");
        }

        $payload = [
            'session' => $this->session,
            'chatId' => $chatId,
            'file' => [
                'mimetype' => 'application/pdf',
                'filename' => $filename ?: basename($filePath),
                'data' => base64_encode((string) file_get_contents($filePath)),
            ],
        ];
        if ($caption !== null && $caption !== '') {
            $payload['caption'] = mb_substr($caption, 0, 1024);
        }

        $res = $this->http(180)->post('/api/sendFile', $payload);
        if (! $res->ok()) {
            throw new RuntimeException('WhatsApp sendFile gagal: '.$res->body());
        }

        return (array) $res->json();
    }

    /**
     * Kirim gambar ke chat/grup via WAHA /api/sendImage (base64).
     *
     * @return array<string,mixed>
     */
    public function sendImage(string $chatId, string $bytes, ?string $caption = null, string $mime = 'image/jpeg', string $filename = 'image.jpg'): array
    {
        $this->ensure();
        $payload = [
            'session' => $this->session,
            'chatId' => $chatId,
            'file' => [
                'mimetype' => $mime,
                'filename' => $filename,
                'data' => base64_encode($bytes),
            ],
        ];
        if ($caption !== null && $caption !== '') {
            $payload['caption'] = mb_substr($caption, 0, 1024);
        }

        $res = $this->http(120)->post('/api/sendImage', $payload);
        if (! $res->ok()) {
            throw new RuntimeException('WhatsApp sendImage gagal: '.$res->body());
        }

        return (array) $res->json();
    }

    /**
     * Kirim pesan terjadwal (teks &/atau gambar) ke grupnya (atau grup default).
     * Gambar tersimpan di disk 'local' (folder whatsapp/).
     */
    public function deliverScheduled(ScheduledMessage $m): void
    {
        $chatId = $m->target_group_id ?: $this->defaultGroupId();
        if (! $chatId) {
            throw new RuntimeException('Grup tujuan pesan belum ditentukan.');
        }

        if ($m->image_path && Storage::disk('local')->exists($m->image_path)) {
            $bytes = Storage::disk('local')->get($m->image_path);
            $this->sendImage($chatId, $bytes, $m->text, $m->image_mime ?: 'image/jpeg', basename($m->image_path));
        } elseif (filled($m->text)) {
            $this->sendMessage($chatId, $m->text);
        } else {
            throw new RuntimeException('Pesan kosong (tanpa teks/gambar).');
        }
    }

    /**
     * Kirim pesan teks ke chat/grup.
     *
     * @return array<string,mixed>
     */
    public function sendMessage(string $chatId, string $text): array
    {
        $this->ensure();
        $res = $this->http(45)->post('/api/sendText', [
            'session' => $this->session,
            'chatId' => $chatId,
            'text' => $text,
        ]);
        if (! $res->ok()) {
            throw new RuntimeException('WhatsApp sendText gagal: '.$res->body());
        }

        return (array) $res->json();
    }
}
