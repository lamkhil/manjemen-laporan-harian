<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SipebaPortalClient;
use App\Services\SipebaPortalUnavailable;
use Illuminate\Http\Client\Response as UpstreamResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * "Barang Saya" — proksi tipis ke API Portal Pegawai Sipeba.
 *
 * Browser hanya bicara dengan Laporan; Laporan meneruskan ke Sipeba dengan token
 * server + identitas pegawai (NIP, nama, bidang). Status & body JSON dari Sipeba
 * diteruskan apa adanya, kecuali:
 *  - Sipeba tidak terkonfigurasi / tidak terjangkau / error 5xx → 503 (pesan ramah);
 *  - Sipeba membalas 401 (token tidak cocok) → 503, karena 401 di frontend Laporan
 *    berarti "sesi login habis" dan akan me-logout pegawai.
 *
 * Kontrak: sipeba/docs/PORTAL-API.md.
 */
class BarangSayaController extends Controller
{
    public const UNAVAILABLE_MESSAGE = 'Layanan inventaris (Sipeba) sedang tidak dapat dihubungi. Silakan coba beberapa saat lagi.';

    public const NO_NIP_MESSAGE = 'Akun Anda belum memiliki NIP, sehingga data barang tidak bisa ditampilkan. Hubungi admin untuk melengkapi NIP Anda.';

    public function __construct(private SipebaPortalClient $sipeba) {}

    public function summary(Request $request): JsonResponse
    {
        return $this->forward($request, 'GET', 'summary');
    }

    public function locations(Request $request): JsonResponse
    {
        return $this->forward($request, 'GET', 'locations');
    }

    public function myItems(Request $request): JsonResponse
    {
        return $this->forward($request, 'GET', 'my-items');
    }

    public function items(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:120',
            'location_id' => 'nullable|integer|min:1',
            'room_id' => 'nullable|integer|min:1',
            'unclaimed' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
        ]);
        if (array_key_exists('unclaimed', $data)) {
            $data['unclaimed'] = $request->boolean('unclaimed') ? 1 : 0;
        }

        return $this->forward($request, 'GET', 'items', array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== 0));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return $this->forward($request, 'GET', "items/{$id}");
    }

    public function claim(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'room_id' => 'nullable|integer|min:1',
            'note' => 'nullable|string|max:500',
        ]);

        return $this->forward($request, 'POST', "items/{$id}/claim", array_filter($data, fn ($v) => $v !== null));
    }

    public function release(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        return $this->forward($request, 'POST', "items/{$id}/release", array_filter($data, fn ($v) => $v !== null));
    }

    public function requests(Request $request): JsonResponse
    {
        return $this->forward($request, 'GET', 'maintenance-requests');
    }

    public function storeRequest(Request $request): JsonResponse
    {
        $user = $this->userWithNip($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        // Cerminan aturan Sipeba agar foto besar ditolak sebelum dikirim ulang.
        // Aturan bisnis (permintaan terbuka, batas tahunan) tetap diputuskan Sipeba.
        $data = $request->validate([
            'item_id' => 'required|integer|min:1',
            'title' => 'required|string|max:120',
            'reason' => 'required|string|max:2000',
            'priority' => 'required|in:low,medium,high',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'title.required' => 'Judul masalah wajib diisi.',
            'title.max' => 'Judul maksimal 120 karakter.',
            'reason.required' => 'Ceritakan masalahnya terlebih dahulu.',
            'reason.max' => 'Cerita masalah maksimal 2000 karakter.',
            'priority.*' => 'Pilih seberapa mendesak perbaikannya.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photo.file' => 'Foto gagal diunggah, coba lagi.',
        ]);

        return $this->respond(fn () => $this->sipeba->sendMultipart($user, 'maintenance-requests', [
            'item_id' => $data['item_id'],
            'title' => $data['title'],
            'reason' => $data['reason'],
            'priority' => $data['priority'],
        ], $request->file('photo')));
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function forward(Request $request, string $method, string $path, array $data = []): JsonResponse
    {
        $user = $this->userWithNip($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        return $this->respond(fn () => $this->sipeba->send($user, $method, $path, $data));
    }

    private function userWithNip(Request $request): User|JsonResponse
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
    private function respond(callable $call): JsonResponse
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

    private function unavailable(): JsonResponse
    {
        return response()->json(['message' => self::UNAVAILABLE_MESSAGE, 'code' => 'sipeba_unavailable'], 503);
    }
}
