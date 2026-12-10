<?php

namespace App\Notifications\Channels;

use App\Jobs\DeliverWebPush;
use Illuminate\Notifications\Notification;

class WebPushChannel
{
    public static function enabled(): bool
    {
        return filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'));
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! self::enabled() || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        // Laporan memakai antrean sync: kirim setelah respons selesai supaya
        // pemanggil (Sipeba) tidak menunggu layanan push browser.
        DeliverWebPush::dispatch($notifiable->getKey(), $notification->toWebPush($notifiable))->afterResponse();
    }
}
