<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pesan WhatsApp terjadwal. 'once' pakai run_at (instant); 'recurring' pakai
 * days (0=Min..6=Sab) + time (HH:MM WIB). Semua evaluasi due dalam WIB.
 */
class ScheduledMessage extends Model
{
    protected $fillable = [
        'title', 'text', 'image_path', 'image_mime',
        'target_group_id', 'target_group_name',
        'schedule_type', 'run_at', 'days', 'time', 'enabled', 'last_sent_at',
    ];

    protected $casts = [
        'days' => 'array',
        'run_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'enabled' => 'boolean',
    ];

    /** Apakah pesan ini jatuh tempo untuk dikirim pada saat $now (WIB). */
    public function isDue(Carbon $now): bool
    {
        if (! $this->enabled) {
            return false;
        }

        if ($this->schedule_type === 'once') {
            return $this->run_at !== null
                && $this->last_sent_at === null
                && $now->gte($this->run_at);
        }

        // recurring
        if (empty($this->days) || ! $this->time) {
            return false;
        }
        if (! in_array((int) $now->dayOfWeek, array_map('intval', $this->days), true)) {
            return false;
        }
        [$h, $m] = array_pad(explode(':', $this->time), 2, '0');
        $slot = $now->copy()->setTime((int) $h, (int) $m, 0);

        // Sudah lewat slot hari ini & belum terkirim untuk slot ini.
        return $now->gte($slot)
            && ($this->last_sent_at === null || $this->last_sent_at->lt($slot));
    }

    /** Ringkasan jadwal untuk ditampilkan. */
    public function getScheduleLabelAttribute(): string
    {
        if ($this->schedule_type === 'once') {
            return $this->run_at
                ? 'Sekali · '.$this->run_at->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB'
                : 'Sekali · (belum diatur)';
        }
        $names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $hari = collect($this->days ?? [])->map(fn ($d) => $names[(int) $d] ?? '?')->implode(', ');

        return 'Berulang · '.($hari ?: '—').' · '.($this->time ?? '--:--').' WIB';
    }
}
