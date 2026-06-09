<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Category;
use App\Models\JenisLayanan;
use App\Models\SubBidang;
use Illuminate\Database\Seeder;

class JenisLayananSeeder extends Seeder
{
    public function run(): void
    {
        $cat = Category::pluck('id', 'slug'); // slug => id
        $sekretariat = Bidang::where('slug', 'sekretariat')->first();
        $pm = Bidang::where('slug', 'penanaman-modal')->first();
        $ptsp = Bidang::where('slug', 'ptsp')->first();
        $klinik = SubBidang::where('name', 'Klinik Investasi')->first();
        $sppNambangan = SubBidang::where('name', 'SPP Nambangan')->first();

        // [name, kategori-slug, bidang_id, sub_bidang_id]
        $rows = [
            // GLOBAL (berlaku semua unit)
            ['Pengaduan Masyarakat', 'pengaduan', null, null],
            ['Permintaan Informasi', 'pelayanan', null, null],

            // SEKRETARIAT
            ['Surat Masuk', 'kegiatan-lainnya', $sekretariat?->id, null],
            ['Surat Keluar', 'kegiatan-lainnya', $sekretariat?->id, null],
            ['Disposisi', 'kegiatan-lainnya', $sekretariat?->id, null],
            ['Rapat / Sosialisasi', 'kegiatan-lainnya', $sekretariat?->id, null],

            // PENANAMAN MODAL
            ['Konsultasi Investasi', 'konsultasi', $pm?->id, null],
            ['Konsultasi LKPM', 'konsultasi', $pm?->id, null],
            ['Verifikasi Berkas SSWALFA', 'pelayanan', $pm?->id, null],
            ['Konsultasi Insentif', 'konsultasi', $pm?->id, null],
            ['Pendampingan OSS', 'konsultasi', $pm?->id, null],

            // PTSP
            ['Konsultasi OSS', 'konsultasi', $ptsp?->id, null],
            ['Penerbitan NIB', 'pelayanan', $ptsp?->id, null],
            ['Penambahan KBLI', 'pelayanan', $ptsp?->id, null],
            ['IMB / PBG', 'pelayanan', $ptsp?->id, null],
            ['Izin Reklame', 'pelayanan', $ptsp?->id, null],
            ['Izin Trayek', 'pelayanan', $ptsp?->id, null],

            // SPESIFIK SUB-BIDANG (contoh: layanan berbeda antar sub-bidang)
            ['Klinik Konsultasi Tatap Muka', 'konsultasi', $pm?->id, $klinik?->id],
            ['Layanan Adminduk SPP Nambangan', 'pelayanan', $ptsp?->id, $sppNambangan?->id],
        ];

        foreach ($rows as $i => [$name, $catSlug, $bidangId, $subBidangId]) {
            JenisLayanan::updateOrCreate(
                ['bidang_id' => $bidangId, 'sub_bidang_id' => $subBidangId, 'name' => $name],
                [
                    'category_id' => $cat[$catSlug] ?? null,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
