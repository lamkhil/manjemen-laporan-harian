<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Google Analytics 4 (GA4) Data API untuk menarik statistik pengunjung
 * website (Firebase Analytics mengalir ke GA4). Autentikasi memakai service
 * account Google Cloud: JWT RS256 ditandatangani private key → ditukar menjadi
 * OAuth access token (di-cache), tanpa SDK Google yang berat.
 */
class GoogleAnalyticsService
{
    private const TOKEN_URI = 'https://oauth2.googleapis.com/token';

    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    private const API_BASE = 'https://analyticsdata.googleapis.com/v1beta';

    /** @var array<string,mixed>|null */
    protected ?array $credentials;

    public function __construct()
    {
        $path = (string) config('services.ga.credentials');
        $this->credentials = ($path !== '' && is_file($path))
            ? json_decode((string) file_get_contents($path), true)
            : null;
    }

    public function isConfigured(): bool
    {
        return is_array($this->credentials)
            && ! empty($this->credentials['client_email'])
            && ! empty($this->credentials['private_key']);
    }

    /**
     * Jumlah metrik (default totalUsers) per tanggal untuk sebuah property GA4.
     * $host opsional: bila diisi, hanya hitung trafik pada hostName tsb (buang
     * noise seperti 127.0.0.1 / *.test).
     *
     * @return array<string,int> Key = tanggal Y-m-d, terurut naik.
     */
    public function report(string $propertyId, Carbon $awal, Carbon $akhir, string $metric = 'totalUsers', ?string $host = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial GA belum dikonfigurasi (services.ga.credentials).');
        }

        $body = [
            'dateRanges' => [[
                'startDate' => $awal->toDateString(),
                'endDate' => $akhir->toDateString(),
            ]],
            'dimensions' => [['name' => 'date']],
            'metrics' => [['name' => $metric]],
            'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
        ];
        if ($host !== null && $host !== '') {
            $body['dimensionFilter'] = [
                'filter' => [
                    'fieldName' => 'hostName',
                    'stringFilter' => ['matchType' => 'EXACT', 'value' => $host],
                ],
            ];
        }

        $response = Http::withToken($this->accessToken())
            ->timeout(45)->retry(2, 1000)
            ->post(self::API_BASE.'/properties/'.$propertyId.':runReport', $body);

        if ($response->failed()) {
            throw new RuntimeException("GA runReport gagal (HTTP {$response->status()}): ".$response->body());
        }

        $out = [];
        foreach ($response->json('rows') ?? [] as $row) {
            $raw = (string) ($row['dimensionValues'][0]['value'] ?? ''); // format YYYYMMDD
            $val = $row['metricValues'][0]['value'] ?? 0;
            if (strlen($raw) === 8 && ctype_digit($raw)) {
                $tgl = substr($raw, 0, 4).'-'.substr($raw, 4, 2).'-'.substr($raw, 6, 2);
                $out[$tgl] = (int) $val;
            }
        }
        ksort($out);

        return $out;
    }

    /** Access token OAuth (di-cache ~55 menit; token berlaku 60 menit). */
    private function accessToken(): string
    {
        return Cache::remember('ga.token.'.md5((string) $this->credentials['client_email']), 3300, function () {
            $now = time();
            $jwt = $this->signJwt([
                'iss' => $this->credentials['client_email'],
                'scope' => self::SCOPE,
                'aud' => $this->credentials['token_uri'] ?? self::TOKEN_URI,
                'iat' => $now,
                'exp' => $now + 3600,
            ]);

            $response = Http::asForm()->timeout(30)->retry(2, 1000)->post(
                $this->credentials['token_uri'] ?? self::TOKEN_URI,
                [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]
            );

            if ($response->failed()) {
                throw new RuntimeException('Gagal menukar JWT ke access token GA (HTTP '.$response->status().'): '.$response->body());
            }

            $token = $response->json('access_token');
            if (! $token) {
                throw new RuntimeException('Access token GA kosong.');
            }

            return $token;
        });
    }

    /** Bangun JWT RS256 ditandatangani private key service account. */
    private function signJwt(array $claims): string
    {
        $segments = [
            $this->b64((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
            $this->b64((string) json_encode($claims)),
        ];
        $signingInput = implode('.', $segments);

        $signature = '';
        if (! openssl_sign($signingInput, $signature, (string) $this->credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani JWT GA (private_key tidak valid?).');
        }
        $segments[] = $this->b64($signature);

        return implode('.', $segments);
    }

    private function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
