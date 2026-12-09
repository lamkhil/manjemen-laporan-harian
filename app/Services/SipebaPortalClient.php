<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Klien server-ke-server ke API Portal Pegawai Sipeba (menu "Barang Saya").
 *
 * Kontrak lengkap: sipeba/docs/PORTAL-API.md. Pegawai dikenali Sipeba dari NIP
 * yang dikirim lewat header X-Portal-User-*; token Bearer hanya ada di server
 * (config services.sipeba_portal) dan tidak pernah dikirim ke browser.
 */
class SipebaPortalClient
{
    /** Batas waktu permintaan biasa (detik). */
    public const TIMEOUT = 10;

    /** Unggah foto butuh waktu lebih lama dari permintaan biasa. */
    public const UPLOAD_TIMEOUT = 30;

    /** @var array<string,mixed> */
    protected array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('services.sipeba_portal', []);
    }

    public function isConfigured(): bool
    {
        return ! empty($this->config['url']) && ! empty($this->config['token']);
    }

    /**
     * Kirim permintaan JSON/query ke Sipeba atas nama $user.
     *
     * @param  array<string,mixed>  $data  query string (GET) atau body JSON (POST)
     *
     * @throws SipebaPortalUnavailable bila belum dikonfigurasi / tidak dapat dihubungi
     */
    public function send(User $user, string $method, string $path, array $data = []): Response
    {
        $request = $this->base($user, self::TIMEOUT)->asJson();

        try {
            return strtoupper($method) === 'GET'
                ? $request->get($this->url($path), $data)
                : $request->post($this->url($path), $data);
        } catch (ConnectionException $e) {
            throw new SipebaPortalUnavailable($e->getMessage(), previous: $e);
        }
    }

    /**
     * Kirim multipart (field + foto opsional) ke Sipeba atas nama $user.
     *
     * @param  array<string,scalar|null>  $fields
     *
     * @throws SipebaPortalUnavailable
     */
    public function sendMultipart(User $user, string $path, array $fields, ?UploadedFile $photo = null, string $photoField = 'photo'): Response
    {
        $request = $this->base($user, $photo ? self::UPLOAD_TIMEOUT : self::TIMEOUT)->asMultipart();

        if ($photo) {
            $request->attach(
                $photoField,
                fopen($photo->getRealPath(), 'r'),
                $photo->getClientOriginalName() ?: ('foto.'.($photo->extension() ?: 'jpg')),
                ['Content-Type' => $photo->getMimeType() ?: 'application/octet-stream'],
            );
        }

        $multipart = [];
        foreach ($fields as $name => $value) {
            if ($value === null) {
                continue;
            }
            $multipart[] = ['name' => $name, 'contents' => (string) $value];
        }

        try {
            return $request->post($this->url($path), $multipart);
        } catch (ConnectionException $e) {
            throw new SipebaPortalUnavailable($e->getMessage(), previous: $e);
        }
    }

    protected function base(User $user, int $timeout): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new SipebaPortalUnavailable('SIPEBA_PORTAL_URL / SIPEBA_PORTAL_TOKEN belum diisi.');
        }

        $headers = [
            'X-Portal-User-Nip' => rawurlencode(trim((string) $user->nip)),
            'X-Portal-User-Name' => rawurlencode(trim((string) $user->name)),
        ];
        $unit = trim((string) $user->bidang?->name);
        if ($unit !== '') {
            $headers['X-Portal-User-Unit'] = rawurlencode($unit);
        }

        return Http::withToken((string) $this->config['token'])
            ->acceptJson()
            ->withHeaders($headers)
            ->connectTimeout(5)
            ->timeout($timeout);
    }

    protected function url(string $path): string
    {
        return rtrim((string) $this->config['url'], '/').'/'.ltrim($path, '/');
    }
}
