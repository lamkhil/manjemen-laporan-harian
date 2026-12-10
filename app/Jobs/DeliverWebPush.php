<?php

namespace App\Jobs;

use App\Models\PushSubscription;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Mengirim satu payload push ke semua perangkat milik pengguna. Langganan
 * yang ditolak permanen (404/410) dihapus; yang gagal terus-menerus dibuang.
 */
class DeliverWebPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    private const MAX_FAILURES = 10;

    public int $tries = 3;

    public function __construct(public int $userId, public array $payload) {}

    public function handle(): void
    {
        if (! WebPushChannel::enabled()) {
            return;
        }

        $subs = PushSubscription::where('user_id', $this->userId)->get();
        if ($subs->isEmpty()) {
            return;
        }

        $push = self::client();
        $body = json_encode($this->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($subs as $sub) {
            $push->queueNotification(Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding,
            ]), $body, ['TTL' => 60 * 60 * 24, 'urgency' => 'high', 'topic' => substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($this->payload['tag'] ?? '')), 0, 32) ?: null]);
        }

        $byHash = $subs->keyBy('endpoint_hash');
        foreach ($push->flush() as $report) {
            $sub = $byHash->get(PushSubscription::hashEndpoint($report->getEndpoint()));
            if (! $sub) {
                continue;
            }
            if ($report->isSuccess()) {
                $sub->forceFill(['last_success_at' => now(), 'failures' => 0])->save();
            } elseif ($report->isSubscriptionExpired() || $sub->failures + 1 >= self::MAX_FAILURES) {
                $sub->delete();
            } else {
                $sub->increment('failures');
                Log::warning('Web push gagal', ['sub' => $sub->id, 'reason' => mb_substr((string) $report->getReason(), 0, 300)]);
            }
        }
    }

    public static function client(): WebPush
    {
        $push = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public_key'),
            'privateKey' => config('services.webpush.private_key'),
        ]], [], 15);
        $push->setReuseVAPIDHeaders(true);

        return $push;
    }
}
