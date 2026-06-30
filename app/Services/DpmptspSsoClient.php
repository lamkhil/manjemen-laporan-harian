<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien API SSO DPMPTSP Surabaya (sumber data pengunjung).
 *
 * Header autentikasi & kredensial diambil dari config('services.dpmptsp_sso').
 * Endpoint divalidasi server: parameter "pelayanan" wajib NIK admin level "su".
 */
class DpmptspSsoClient
{
    /** @var array<string,mixed> */
    protected array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('services.dpmptsp_sso', []);
    }

    public function isConfigured(): bool
    {
        return ! empty($this->config['username'])
            && ! empty($this->config['password'])
            && ! empty($this->config['pelayanan']);
    }

    /**
     * Ambil jumlah pengunjung SIPINTAR per tanggal pada rentang [awal, akhir].
     *
     * @return array<int,array{tanggal:string,jumlah:int}> Baris harian terurut tanggal.
     */
    public function sipintar(Carbon $awal, Carbon $akhir): array
    {
        $payload = $this->post((string) $this->config['sipintar_url'], [
            'awal' => $awal->toDateString(),
            'akhir' => $akhir->toDateString(),
            'lokasi' => $this->config['lokasi'] ?? 'Surabaya',
            'pelayanan' => $this->config['pelayanan'],
        ]);

        return collect($payload['data'] ?? [])
            ->map(fn ($row) => [
                'tanggal' => substr((string) ($row['tanggal'] ?? ''), 0, 10),
                'jumlah' => (int) ($row['jumlah'] ?? 0),
            ])
            ->filter(fn ($row) => $row['tanggal'] !== '')
            ->values()
            ->all();
    }

    /**
     * Ambil jumlah pengunjung Website per tanggal pada rentang [awal, akhir].
     *
     * Server bisa mengembalikan beberapa tipe per tanggal (mis. PROFIL & VirtualMPP).
     * Beri $tipe untuk memfilter satu kanal saja; jika null seluruh tipe digabung.
     * Baris dengan tanggal sama tetap dijumlahkan agar hasilnya satu nilai per tanggal.
     *
     * @return array<int,array{tanggal:string,jumlah:int}> Baris harian terurut tanggal.
     */
    public function pengunjung(Carbon $awal, Carbon $akhir, ?string $tipe = null): array
    {
        $body = [
            'awal' => $awal->toDateString(),
            'akhir' => $akhir->toDateString(),
            'pelayanan' => $this->config['pelayanan'],
        ];
        if ($tipe !== null && $tipe !== '') {
            $body['tipe'] = $tipe;
        }

        $payload = $this->post((string) $this->config['pengunjung_url'], $body);

        return collect($payload['data'] ?? [])
            ->map(fn ($row) => [
                'tanggal' => substr((string) ($row['tanggal'] ?? ''), 0, 10),
                'jumlah' => (int) ($row['jumlah'] ?? 0),
            ])
            ->filter(fn ($row) => $row['tanggal'] !== '')
            ->groupBy('tanggal')
            ->map(fn ($group, $tanggal) => [
                'tanggal' => $tanggal,
                'jumlah' => (int) $group->sum('jumlah'),
            ])
            ->sortKeys()
            ->values()
            ->all();
    }

    /**
     * POST ber-header autentikasi SSO; mengembalikan body JSON terdekode.
     *
     * @param  array<string,mixed>  $body
     * @return array<string,mixed>
     */
    protected function post(string $url, array $body): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial SSO DPMPTSP belum dikonfigurasi (services.dpmptsp_sso).');
        }

        $response = Http::asForm()
            ->withHeaders([
                'username' => $this->config['username'],
                'password' => $this->config['password'],
            ])
            ->timeout(30)
            ->retry(2, 1000)
            ->post($url, $body);

        if ($response->failed()) {
            throw new RuntimeException("Permintaan SSO gagal (HTTP {$response->status()}) ke {$url}.");
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException("Respons SSO bukan JSON yang valid dari {$url}.");
        }

        if (($json['status'] ?? false) !== true) {
            $message = $json['message'] ?? 'Tidak diketahui';
            throw new RuntimeException("SSO menolak permintaan: {$message}");
        }

        return $json;
    }
}
