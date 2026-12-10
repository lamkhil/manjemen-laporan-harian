<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\SipebaUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * Menerima kabar dari Sipeba untuk pegawai (dikenali dari NIP) dan
 * meneruskannya ke lonceng + HP. Diautentikasi dengan token portal yang sama
 * yang dipakai Laporan untuk memanggil Sipeba (services.sipeba_portal.token).
 * Kontrak: sipeba/docs/PORTAL-API.md, bagian "Notifikasi ke Laporan".
 */
class SipebaWebhookController extends Controller
{
    private const TARGETS = ['stock_request', 'item'];

    public function notify(Request $request): JsonResponse
    {
        $token = (string) config('services.sipeba_portal.token');
        abort_if(strlen($token) < 32, 503, 'Integrasi Sipeba belum dikonfigurasi.');
        abort_unless(hash_equals($token, (string) $request->bearerToken()), 401, 'Token tidak valid.');

        $data = $request->validate([
            'nip' => ['required', 'string', 'max:50'],
            'category' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:1000'],
            'target' => ['nullable', 'array'],
            'target.type' => ['required_with:target', 'string'],
            'target.id' => ['required_with:target', 'integer'],
        ]);

        $users = User::where('nip', trim($data['nip']))->get();
        if ($users->isEmpty()) {
            return response()->json(['message' => 'Pegawai dengan NIP ini belum punya akun Laporan.'], 404);
        }

        Notification::send($users, new SipebaUpdate($data['category'], $data['title'], $data['body'], self::url($data['target'] ?? null)));

        return response()->json(['delivered' => $users->count()], 201);
    }

    /** Peta target Sipeba → halaman Laporan. */
    private static function url(?array $target): string
    {
        return match ($target['type'] ?? null) {
            'stock_request' => '/minta-barang?tab=permintaan&permintaan='.(int) $target['id'],
            'item' => '/barang/'.(int) $target['id'],
            default => '/notifikasi',
        };
    }
}
