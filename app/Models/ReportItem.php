<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportItem extends Model
{
    protected $fillable = [
        'report_id',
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
}
