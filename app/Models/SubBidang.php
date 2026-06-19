<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubBidang extends Model
{
    protected $table = 'sub_bidangs';

    protected $fillable = [
        'bidang_id',
        'name',
        'description',
        'is_active',
        'sort_order',
        'display_orders',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'display_orders' => 'array',
        ];
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function lokets(): BelongsToMany
    {
        return $this->belongsToMany(
            Loket::class,
            'loket_sub_bidang'
        )
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }
}
