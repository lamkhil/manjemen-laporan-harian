<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ProxiesSipebaPortal;
use App\Services\SipebaPortalClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Minta Barang" — pegawai meminta barang persediaan (ATK, tinta, dll.) dari
 * gudang dan memantau statusnya. Proksi tipis ke API Portal Pegawai Sipeba,
 * mekanismenya sama dengan "Barang Saya" (trait ProxiesSipebaPortal).
 *
 * Kontrak: sipeba/docs/PORTAL-API.md, bagian "Permintaan barang persediaan".
 */
class MintaBarangController extends Controller
{
    use ProxiesSipebaPortal;

    public function __construct(private SipebaPortalClient $sipeba) {}

    public function categories(Request $request): JsonResponse
    {
        return $this->forward($request, 'GET', 'stock/categories');
    }

    public function items(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|min:1',
            'available' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
        ]);
        if (array_key_exists('available', $data)) {
            $data['available'] = $request->boolean('available') ? 1 : 0;
        }

        return $this->forward($request, 'GET', 'stock/items', array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== 0));
    }

    public function requests(Request $request): JsonResponse
    {
        return $this->forward($request, 'GET', 'stock-requests');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return $this->forward($request, 'GET', "stock-requests/{$id}");
    }

    public function store(Request $request): JsonResponse
    {
        // Cerminan validasi Sipeba agar pesan ramah muncul tanpa bolak-balik.
        // Aturan bisnis (barang nonaktif, stok) tetap diputuskan Sipeba.
        $data = $request->validate([
            'purpose' => 'nullable|string|max:1000',
            'lines' => 'required|array|min:1|max:30',
            'lines.*.stock_item_id' => 'required|integer|min:1',
            'lines.*.qty' => 'required|integer|min:1|max:10000',
            'lines.*.notes' => 'nullable|string|max:255',
        ], [
            'purpose.max' => 'Keperluan maksimal 1000 karakter.',
            'lines.required' => 'Pilih minimal satu barang.',
            'lines.min' => 'Pilih minimal satu barang.',
            'lines.max' => 'Maksimal 30 jenis barang dalam satu permintaan.',
            'lines.*.qty.min' => 'Jumlah minimal 1.',
            'lines.*.qty.max' => 'Jumlah terlalu besar.',
            'lines.*.qty.*' => 'Jumlah harus berupa angka.',
            'lines.*.notes.max' => 'Catatan per barang maksimal 255 karakter.',
            'lines.*.stock_item_id.*' => 'Barang tidak valid.',
        ]);

        $body = ['lines' => array_map(fn (array $l) => array_filter([
            'stock_item_id' => (int) $l['stock_item_id'],
            'qty' => (int) $l['qty'],
            'notes' => isset($l['notes']) && trim($l['notes']) !== '' ? trim($l['notes']) : null,
        ], fn ($v) => $v !== null), array_values($data['lines']))];
        if (isset($data['purpose']) && trim($data['purpose']) !== '') {
            $body['purpose'] = trim($data['purpose']);
        }

        return $this->forward($request, 'POST', 'stock-requests', $body);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        return $this->forward($request, 'POST', "stock-requests/{$id}/cancel");
    }
}
