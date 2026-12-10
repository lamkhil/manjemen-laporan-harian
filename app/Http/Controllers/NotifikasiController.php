<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\SipebaUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Lonceng notifikasi pegawai + langganan Web Push. */
class NotifikasiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $page = $request->user()->notifications()
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->latest()->paginate((int) $request->input('per_page', 20));

        return response()->json([
            'data' => collect($page->items())->map(fn ($n) => self::present($n))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'unread' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $u = $request->user();
        $latest = $u->notifications()->latest()->first();

        return response()->json([
            'unread' => $u->unreadNotifications()->count(),
            'latest' => $latest ? self::present($latest) : null,
            'push_available' => WebPushChannel::enabled(),
            'public_key' => config('services.webpush.public_key'),
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['unread' => 0]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        abort_unless(WebPushChannel::enabled(), 503, 'Notifikasi push belum diaktifkan di server.');
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'starts_with:https://', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', Rule::in(['aesgcm', 'aes128gcm'])],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['content_encoding'] ?? 'aes128gcm',
                'device' => Str::limit((string) $request->userAgent(), 115, ''),
                'failures' => 0,
            ],
        );

        return response()->json(['devices' => $request->user()->pushSubscriptions()->count()], 201);
    }

    public function unsubscribe(Request $request): Response
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        $request->user()->pushSubscriptions()->where('endpoint_hash', PushSubscription::hashEndpoint($data['endpoint']))->delete();

        return response()->noContent();
    }

    public function test(Request $request): JsonResponse
    {
        $request->user()->notify(new SipebaUpdate('system', 'Uji notifikasi berhasil',
            'Notifikasi Laporan sudah sampai. Anda tidak perlu melakukan apa pun.', '/notifikasi'));

        return response()->json(['devices' => $request->user()->pushSubscriptions()->count()]);
    }

    private static function present(DatabaseNotification $n): array
    {
        return [
            'id' => $n->id,
            'category' => $n->data['category'] ?? 'system',
            'title' => $n->data['title'] ?? 'Pemberitahuan',
            'body' => $n->data['body'] ?? null,
            'url' => $n->data['url'] ?? null,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at?->toIso8601String(),
        ];
    }
}
