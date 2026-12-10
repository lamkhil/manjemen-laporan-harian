<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu langganan Web Push = satu browser/perangkat milik pengguna. */
class PushSubscription extends Model
{
    protected $fillable = [
        'user_id', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token',
        'content_encoding', 'device', 'last_success_at', 'failures',
    ];

    protected $hidden = ['public_key', 'auth_token'];

    protected function casts(): array
    {
        return ['last_success_at' => 'datetime', 'failures' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
