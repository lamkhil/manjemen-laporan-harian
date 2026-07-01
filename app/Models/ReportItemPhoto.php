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

    /** Disk penyimpanan lampiran (public/local/s3), dari config LAMPIRAN_DISK. */
    public static function disk(): string
    {
        return (string) config('filesystems.lampiran_disk', 'public');
    }

    public function getUrlAttribute(): ?string
    {
        if ($this->link) {
            return $this->link;
        }

        return $this->path ? Storage::disk(self::disk())->url($this->path) : null;
    }

    /**
     * Path file LOKAL yang bisa dibaca DomPDF/GD saat generate PDF/kolase.
     * Disk lokal → path langsung; disk remote (s3) → unduh ke cache temp lokal.
     */
    public function localPath(): ?string
    {
        if (! $this->path) {
            return null;
        }

        $disk = self::disk();
        if ($disk === 'public') {
            return storage_path('app/public/'.$this->path);
        }
        if ($disk === 'local') {
            return storage_path('app/private/'.$this->path);
        }

        // Remote (s3/MinIO): cache ke temp lokal supaya DomPDF/GD bisa membaca file.
        $tmp = storage_path('app/tmp/lampiran/'.md5($this->path).'-'.basename($this->path));
        if (! is_file($tmp)) {
            @mkdir(dirname($tmp), 0775, true);
            try {
                $bytes = Storage::disk($disk)->get($this->path);
            } catch (\Throwable $e) {
                return null;
            }
            if ($bytes === null) {
                return null;
            }
            file_put_contents($tmp, $bytes);
        }

        return $tmp;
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
