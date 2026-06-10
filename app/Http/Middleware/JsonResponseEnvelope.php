<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Standarisasi semua response JSON pada grup /api menjadi amplop seragam:
 *
 *   { "status": bool, "message": string, "data": mixed, "errors": object|null }
 *
 * - Sukses (HTTP < 400): status=true, data = payload asli controller.
 * - Gagal  (HTTP >= 400): status=false, message & errors dipertahankan di level
 *   atas agar kode frontend lama (err.response.data.message / .errors) tetap jalan.
 *
 * Response non-JSON (mis. PDF/streamed download) dibiarkan apa adanya.
 */
class JsonResponseEnvelope
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Hanya proses JsonResponse murni (lewati BinaryFileResponse, StreamedResponse, view, dll).
        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $payload = $response->getData(true);
        $status = $response->getStatusCode();
        $isSuccess = $status >= 200 && $status < 300;

        // Hindari membungkus dua kali jika sudah berbentuk amplop.
        if (is_array($payload)
            && array_key_exists('status', $payload)
            && array_key_exists('message', $payload)
            && array_key_exists('data', $payload)) {
            return $response;
        }

        if ($isSuccess) {
            $message = 'Berhasil';
            $data = $payload;

            // Hanya pisahkan message bila controller memang sudah mengembalikan
            // bentuk {message, data} — supaya tidak pernah menghilangkan field dari
            // objek yang kebetulan memiliki kolom 'message'.
            if (is_array($payload)
                && array_key_exists('message', $payload)
                && array_key_exists('data', $payload)
                && is_string($payload['message'])) {
                $message = $payload['message'];
                $data = $payload['data'];
            }

            $envelope = [
                'status' => true,
                'message' => $message,
                'data' => $data,
            ];
        } else {
            $message = is_array($payload) && isset($payload['message']) && is_string($payload['message'])
                ? $payload['message']
                : ($status >= 500 ? 'Terjadi kesalahan pada server.' : 'Permintaan tidak dapat diproses.');

            $errors = is_array($payload) && isset($payload['errors']) ? $payload['errors'] : null;

            $envelope = [
                'status' => false,
                'message' => $message,
                'data' => null,
                // Dipertahankan di level atas demi kompatibilitas frontend.
                'errors' => $errors,
            ];
        }

        $response->setData($envelope);

        return $response;
    }
}
