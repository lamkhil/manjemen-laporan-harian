<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = [
        'bidang_id',
        'sub_bidang_id',
        'scope_level',
        'name',
        'slug',
        'color',
        'icon',
        'is_violation',
        'is_service',
        'is_perizinan',
        'is_count_only',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_violation' => 'boolean',
            'is_service' => 'boolean',
            'is_perizinan' => 'boolean',
            'is_count_only' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function subBidang(): BelongsTo
    {
        return $this->belongsTo(SubBidang::class);
    }

    // Cakupan multi: kategori bisa ditautkan ke beberapa bidang ATAU beberapa sub bidang.
    public function bidangs(): BelongsToMany
    {
        return $this->belongsToMany(Bidang::class, 'category_bidang');
    }

    public function subBidangs(): BelongsToMany
    {
        return $this->belongsToMany(SubBidang::class, 'category_sub_bidang');
    }

    public function reportItems(): HasMany
    {
        return $this->hasMany(ReportItem::class);
    }
}
