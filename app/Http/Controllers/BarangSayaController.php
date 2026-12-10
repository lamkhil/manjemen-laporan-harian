<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ProxiesSipebaPortal;
use App\Services\SipebaPortalClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Barang Saya" — proksi tipis ke API Portal Pegawai Sipeba.
 *
 * Browser hanya bicara dengan Laporan; Laporan meneruskan ke Sipeba dengan token
 * server + identitas pegawai (NIP, nama, bidang). Aturan penerusan status/body
 * ada di trait ProxiesSipebaPortal.
 *
 * Kontrak: sipeba/docs/PORTAL-API.md.
 */
class BarangSayaController extends Controller
{
    use ProxiesSipebaPortal;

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
}
