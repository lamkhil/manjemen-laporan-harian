<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Konfigurasi publik untuk frontend (mis. site key captcha).
     */
    public function config(): JsonResponse
    {
        return response()->json([
            'turnstile_site_key' => config('services.turnstile.site_key'),
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nip' => 'required|string|max:32',
            'password' => 'required|string',
        ]);

        $this->verifyTurnstile($request);

        $nip = preg_replace('/\s+/', '', $data['nip']);

        $user = User::where('nip', $nip)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'nip' => ['NIP/NIK atau password salah.'],
            ]);
        }

        $token = $user->createToken('spa-' . now()->timestamp)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load(['bidang:id,name', 'defaultSubBidang:id,name', 'defaultLoket:id,name']),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user()->load(['bidang:id,name', 'defaultSubBidang:id,name', 'defaultLoket:id,name']));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'logout ok']);
    }

    /**
     * Verifikasi token Cloudflare Turnstile. Dilewati bila secret belum dikonfigurasi.
     */
    protected function verifyTurnstile(Request $request): void
    {
        $secret = config('services.turnstile.secret_key');
        if (! $secret) {
            return;
        }

        $token = $request->input('cf-turnstile-response');
        if (! $token) {
            throw ValidationException::withMessages([
                'captcha' => ['Verifikasi captcha wajib diselesaikan.'],
            ]);
        }

        $resp = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $request->ip(),
        ]);

        if (! ($resp->successful() && $resp->json('success') === true)) {
            throw ValidationException::withMessages([
                'captcha' => ['Verifikasi captcha gagal. Silakan coba lagi.'],
            ]);
        }
    }
}
