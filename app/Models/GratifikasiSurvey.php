<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GratifikasiSurvey extends Model
{
    protected $table = 'gratifikasi_surveys';

    protected $fillable = [
        'user_id',
        'bidang_id',
        'sub_bidang_id',
        // Q1
        'ada_gratifikasi',
        // Q2
        'frekuensi',
        // Q3
        'bentuk',
        'bentuk_lain',
        // Q4
        'pemberi',
        'pemberi_lain',
        'pemberi_nama',
        // Q5
        'tujuan',
        'tujuan_lain',
        // Q6
        'nilai_perkiraan',
        // Q7
        'sudah_dilaporkan',
        // Q8a / Q9a (sudah dilaporkan)
        'dilaporkan_kepada',
        'dilaporkan_kepada_lain',
        'waktu_pelaporan',
        // Q8b / Q9b (belum dilaporkan)
        'alasan_belum_lapor',
        'alasan_belum_lapor_lain',
        'status_pemberian',
        // Q10
        'saran',
        // Detail opsional (pelengkap)
        'nilai',
        'hubungan',
        'lokasi',
        'tanggal_penerimaan',
        'uraian',
        // Periode
        'survey_date',
        'period_week',
    ];

    protected function casts(): array
    {
        return [
            'ada_gratifikasi' => 'boolean',
            'sudah_dilaporkan' => 'boolean',
            'nilai' => 'integer',
            'tanggal_penerimaan' => 'date',
            'survey_date' => 'date',
            'period_week' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function subBidang(): BelongsTo
    {
        return $this->belongsTo(SubBidang::class);
    }

    /**
     * Batasi survei ke yang boleh dilihat user.
     * Admin: semua. Koordinator sub-bidang: seluruh sub-bidangnya.
     * Koordinator bidang: seluruh bidangnya. Selain itu: miliknya sendiri.
     */
    public function scopeVisibleTo($query, ?User $user)
    {
        if (! $user || $user->isAdmin()) {
            return $query;
        }
        if ($user->isKoordinatorSubbidang() && $user->default_sub_bidang_id) {
            return $query->where('sub_bidang_id', $user->default_sub_bidang_id);
        }
        if ($user->isKoordinatorBidang() && $user->bidang_id) {
            return $query->where('bidang_id', $user->bidang_id);
        }

        return $query->where('user_id', $user->id);
    }
}
