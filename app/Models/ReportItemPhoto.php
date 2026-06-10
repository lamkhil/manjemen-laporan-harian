<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ReportItemPhoto extends Model
{
    protected $fillable = [
        'report_item_id',
        'path',
        'link',
        'original_name',
        'mime',
        'size',
        'sort_order',
    ];

    protected $appends = ['url', 'is_image', 'is_link'];

    public function reportItem(): BelongsTo
    {
        return $this->belongsTo(ReportItem::class);
    }

    public function getUrlAttribute(): ?string
    {
        if ($this->link) {
            return $this->link;
        }

        return $this->path ? Storage::disk('public')->url($this->path) : null;
    }

    public function getIsLinkAttribute(): bool
    {
        return ! empty($this->link);
    }

    public function getIsImageAttribute(): bool
    {
        return empty($this->link) && str_starts_with((string) $this->mime, 'image/');
    }
}
