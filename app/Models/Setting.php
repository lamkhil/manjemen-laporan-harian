<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key-value setting sederhana (value disimpan JSON). Dipakai untuk konfigurasi
 * runtime yang diubah lewat UI, mis. grup WhatsApp tujuan laporan.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::find($key);
        if (! $row) {
            return $default;
        }
        $decoded = json_decode((string) $row->value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]
        );
    }
}
