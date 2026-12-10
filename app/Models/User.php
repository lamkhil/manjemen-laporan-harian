<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'nip',
        'email',
        'password',
        'role',
        'bidang_id',
        'default_sub_bidang_id',
        'default_loket_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'admin';
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function gratifikasiSurveys(): HasMany
    {
        return $this->hasMany(GratifikasiSurvey::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function defaultSubBidang(): BelongsTo
    {
        return $this->belongsTo(SubBidang::class, 'default_sub_bidang_id');
    }

    public function defaultLoket(): BelongsTo
    {
        return $this->belongsTo(Loket::class, 'default_loket_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isKoordinatorBidang(): bool
    {
        return $this->role === 'koordinator_bidang';
    }

    public function isKoordinatorSubbidang(): bool
    {
        return $this->role === 'koordinator_subbidang';
    }

    /**
     * Apakah user boleh mengelola master data (sebagian/penuh sesuai scope).
     */
    public function canManageMasterData(): bool
    {
        return in_array($this->role, ['admin', 'koordinator_bidang', 'koordinator_subbidang'], true);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }
}
