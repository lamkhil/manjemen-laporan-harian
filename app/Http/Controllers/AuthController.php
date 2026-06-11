<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Konfigurasi publik untuk frontend (mis. site key captcha).
     */
    public function config(Request $request): JsonResponse
    {
        return response()->json([
            // Sembunyikan captcha saat diakses dari localhost (pengembangan).
            'turnstile_site_key' => $this->isLocalRequest($request) ? null : config('services.turnstile.site_key'),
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

    /**
     * Pengaturan profil: user mengubah data dirinya sendiri (nama, email, password).
     * Tidak bisa mengubah role/unit (itu wewenang admin).
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        // Ganti password wajib memverifikasi password saat ini.
        if (! empty($data['password'])) {
            if (! Hash::check($data['current_password'] ?? '', $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Password saat ini salah.'],
                ]);
            }
            $user->password = Hash::make($data['password']);
        }

        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $user->name = $data['name'];
        }
        if (array_key_exists('email', $data)) {
            $user->email = $data['email'] ?: null;
        }

        $user->save();

        return response()->json(
            $user->fresh()->load(['bidang:id,name', 'defaultSubBidang:id,name', 'defaultLoket:id,name']),
        );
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
        if (! $secret || $this->isLocalRequest($request)) {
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

    /**
     * Apakah request berasal dari localhost (mis. sedang pengembangan)?
     */
    protected function isLocalRequest(Request $request): bool
    {
        return in_array($request->getHost(), ['localhost', '127.0.0.1', '::1'], true);
    }
}
