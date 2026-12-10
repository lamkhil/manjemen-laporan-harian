<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use App\Services\SipebaPortalClient;
use App\Services\SipebaPortalUnavailable;
use Illuminate\Http\Client\Response as UpstreamResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Proksi tipis ke API Portal Pegawai Sipeba (dipakai menu "Barang Saya" dan
 * "Minta Barang").
 *
 * Status & body JSON dari Sipeba diteruskan apa adanya, kecuali:
 *  - Sipeba tidak terkonfigurasi / tidak terjangkau / error 5xx → 503 (pesan ramah);
 *  - Sipeba membalas 401 (token tidak cocok) → 503, karena 401 di frontend Laporan
 *    berarti "sesi login habis" dan akan me-logout pegawai.
 *
 * Kelas pemakai wajib punya properti `$sipeba` (SipebaPortalClient).
 *
 * @property SipebaPortalClient $sipeba
 */
trait ProxiesSipebaPortal
{
    public const UNAVAILABLE_MESSAGE = 'Layanan inventaris (Sipeba) sedang tidak dapat dihubungi. Silakan coba beberapa saat lagi.';

    public const NO_NIP_MESSAGE = 'Akun Anda belum memiliki NIP, sehingga data barang tidak bisa ditampilkan. Hubungi admin untuk melengkapi NIP Anda.';

    /**
     * @param  array<string,mixed>  $data
     */
    protected function forward(Request $request, string $method, string $path, array $data = []): JsonResponse
    {
        $user = $this->userWithNip($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        return $this->respond(fn () => $this->sipeba->send($user, $method, $path, $data));
    }

    protected function userWithNip(Request $request): User|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (trim((string) $user->nip) === '') {
            return response()->json(['message' => self::NO_NIP_MESSAGE], 422);
        }

        return $user;
    }

    /**
     * @param  callable():UpstreamResponse  $call
     */
    protected function respond(callable $call): JsonResponse
    {
        try {
            $upstream = $call();
        } catch (SipebaPortalUnavailable $e) {
            Log::warning('Sipeba portal tidak tersedia: '.$e->getMessage());

            return $this->unavailable();
        }

        $status = $upstream->status();
        $body = $upstream->json();

        if ($status === 401 || $status >= 500) {
            Log::warning('Sipeba portal membalas HTTP '.$status, ['body' => mb_substr($upstream->body(), 0, 500)]);

            return $this->unavailable();
        }

        if (! is_array($body)) {
            // Balasan non-JSON (mis. halaman HTML proxy) — jangan bocorkan isinya.
            return $status < 400
                ? $this->unavailable()
                : response()->json(['message' => 'Permintaan tidak dapat diproses.'], $status);
        }

        return response()->json($body, $status);
    }

    protected function unavailable(): JsonResponse
    {
        return response()->json(['message' => self::UNAVAILABLE_MESSAGE, 'code' => 'sipeba_unavailable'], 503);
    }
}
