<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loket extends Model
{
    protected $table = 'lokets';

    protected $fillable = [
        'name',
        'sub_bidang_id',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subBidangs()
    {
        return $this->belongsToMany(
            SubBidang::class,
            'loket_sub_bidang'
        );
    }
}
