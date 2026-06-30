<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportItem extends Model
{
    protected $fillable = [
        'report_id',
        'petugas_id',
        'category_id',
        'sub_bidang_id',
        'loket_id',
        'jenis_layanan_id',
        'jumlah',
        'berkas_masuk',
        'perlu_perbaikan',
        'proses',
        'selesai',
        'time',
        'location',
        'notes',
        'sort_order',
        'nib',
        'applicant_name',
        'gender',
        'company',
        'company_address',
        'phone',
        'email',
        'purpose',
        'complaint',
        'solution',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'berkas_masuk' => 'integer',
            'perlu_perbaikan' => 'integer',
            'proses' => 'integer',
            'selesai' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subBidang(): BelongsTo
    {
        return $this->belongsTo(SubBidang::class);
    }

    public function loket(): BelongsTo
    {
        return $this->belongsTo(Loket::class);
    }

    public function jenisLayanan(): BelongsTo
    {
        return $this->belongsTo(JenisLayanan::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReportItemPhoto::class)->orderBy('sort_order');
    }

    /**
     * Batasi item ke yang boleh dilihat user.
     * Admin: semua. User dengan sub-bidang: seluruh item sub-bidangnya.
     * User bidang (tanpa sub-bidang): seluruh item unitnya. Selain itu: miliknya.
     */
    public function scopeVisibleTo($query, ?User $user)
    {
        if (! $user || $user->isAdmin()) {
            return $query;
        }
        if ($user->default_sub_bidang_id) {
            return $query->where('report_items.sub_bidang_id', $user->default_sub_bidang_id);
        }
        if ($user->bidang_id) {
            return $query->whereHas('report', fn ($q) => $q->where('bidang_id', $user->bidang_id));
        }

        return $query->whereHas('report', fn ($q) => $q->where('user_id', $user->id));
    }
}
