<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\JenisLayanan;
use Illuminate\Database\Seeder;

/**
 * Daftar layanan MPP (tenant/agensi) untuk rekap kehadiran pemohon.
 * Dibuat sebagai jenis layanan GLOBAL (tanpa bidang/sub-bidang), induk→sub via parent_id.
 *
 * Idempotent (firstOrCreate) & non-destruktif — aman dijalankan ulang di produksi:
 *   php artisan db:seed --class=MppJenisLayananSeeder
 *
 * TIDAK diwire ke DatabaseSeeder; jalankan manual bila ingin memuat daftar ini.
 */
class MppJenisLayananSeeder extends Seeder
{
    public function run(): void
    {
        $serviceCat = Category::where('is_service', true)->orderBy('id')->value('id');

        // [nama induk, [sub-layanan...]]
        $data = [
            ['BADAN PERTANAHAN', []],
            ['PDAM', []],
            ['PTUN', []],
            ['PENGADILAN AGAMA', []],
            ['PENGADILAN NEGERI', []],
            ['BPJS KESEHATAN', []],
            ['BPJS KETENAGAKERJAAN', []],
            ['BURSA KERJA', []],
            ['BNN KOTA SURABAYA', []],
            ['PT POS INDONESIA', []],
            ['KEJAKSAAN NEGERI', []],
            ['KEJAKSAAN TANJUNG PERAK', []],
            ['DIREKTORAT JENDERAL PAJAK', []],
            ['KEPOLISIAN SIM', []],
            ['KEPOLISIAN TILANG ELEKTRONIK', []],
            ['KEPOLISIAN SKCK', []],
            ['DLH', []],
            ['DISHUB', []],
            ['DPRKPP', []],
            ['BAPENDA', ['PAJAK REKLAME', 'RETRIBUSI PBB']],
            ['DISPENDUKCAPIL', ['KTP', 'KEPENDUDUKAN', 'YOB (YEAR OF BIRTH)']],
            ['PTSP SURABAYA PUSAT', [
                'PENGAMBILAN PERIZINAN',
                'RETRIBUSI BPKAD',
                'DISPENDIK DAN DISBUDPORAPAR',
                'VERIFIKASI PTSP',
                'VERIFIKASI DISHUB',
                'VERIFIKASI DINKES',
                'VERIFIKASI DINKOPPERDAG',
                'PENGADUAN TEKNIS',
                'LOKET LANSIA DIFABEL',
                'LOKET MANDIRI',
                'KONSULTASI INFORMASI',
            ]],
            ['BPBJAP KOTA SURABAYA', ['e-katalog', 'Barang dan Jasa']],
            ['KLINIK INVESTASI', ['Konsultasi Perijinan', 'KONSULTASI LKPM']],
        ];

        $order = 0;
        foreach ($data as [$name, $children]) {
            $parent = JenisLayanan::firstOrCreate(
                ['bidang_id' => null, 'sub_bidang_id' => null, 'name' => $name],
                ['category_id' => $serviceCat, 'parent_id' => null, 'is_active' => true, 'sort_order' => $order],
            );
            $order++;

            foreach ($children as $ci => $childName) {
                JenisLayanan::firstOrCreate(
                    ['bidang_id' => null, 'sub_bidang_id' => null, 'name' => $childName],
                    ['category_id' => $serviceCat, 'parent_id' => $parent->id, 'is_active' => true, 'sort_order' => $ci],
                );
            }
        }
    }
}
