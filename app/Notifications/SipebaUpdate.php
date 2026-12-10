<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Kabar dari Sipeba untuk pegawai (permintaan barang, perbaikan, tanggung
 * jawab barang). Tercatat di lonceng; dikirim juga ke HP bila berlangganan.
 */
class SipebaUpdate extends Notification
{
    use Queueable;

    public function __construct(
        public string $category,
        public string $title,
        public string $body,
        public ?string $url = null,
    ) {}

    public function via(User $notifiable): array
    {
        $channels = ['database'];
        if (WebPushChannel::enabled() && $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    public function toArray(User $notifiable): array
    {
        return [
            'source' => 'sipeba',
            'category' => $this->category,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ];
    }

    public function toWebPush(User $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url ?: '/notifikasi',
            'tag' => $this->category.'-'.$this->id,
            'unread' => $notifiable->unreadNotifications()->count(),
        ];
    }
}
