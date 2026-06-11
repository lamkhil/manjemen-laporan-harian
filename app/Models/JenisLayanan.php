<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisLayanan extends Model
{
    protected $table = 'jenis_layanans';

    protected $fillable = [
        'bidang_id',
        'sub_bidang_id',
        'scope_level',
        'category_id',
        'parent_id',
        'name',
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

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function subBidang(): BelongsTo
    {
        return $this->belongsTo(SubBidang::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(JenisLayanan::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(JenisLayanan::class, 'parent_id');
    }

    // Cakupan multi (scope_level = bidang/sub_bidang): bisa ke beberapa unit/sub.
    public function bidangs(): BelongsToMany
    {
        return $this->belongsToMany(Bidang::class, 'jenis_layanan_bidang');
    }

    public function subBidangs(): BelongsToMany
    {
        return $this->belongsToMany(SubBidang::class, 'jenis_layanan_sub_bidang');
    }
}
