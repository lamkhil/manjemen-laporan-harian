<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Loket;
use App\Models\SubBidang;
use Illuminate\Database\Seeder;

class SubBidangSeeder extends Seeder
{
    public function run(): void
    {
        $pm = Bidang::where('slug', 'penanaman-modal')->first();
        $ptsp = Bidang::where('slug', 'ptsp')->first();

        // [name, bidang, description]
        $rows = [
            ['Klinik Investasi', $pm, 'Klinik Investasi DPMPTSP (konsultasi & perizinan penanaman modal)'],
            ['SPP Pusat', $ptsp, 'Sentra Pelayanan Publik Pusat'],
            ['SPP Nambangan', $ptsp, 'Sentra Pelayanan Publik Nambangan'],
            ['SPP Menur', $ptsp, 'Sentra Pelayanan Publik Menur'],
            ['SPP Joyoboyo', $ptsp, 'Sentra Pelayanan Publik Joyoboyo'],
            ['SPP Pakal', $ptsp, 'Sentra Pelayanan Publik Pakal'],
        ];

        foreach ($rows as $i => [$name, $bidang, $desc]) {
            $sub = SubBidang::updateOrCreate(
                ['name' => $name],
                [
                    'bidang_id' => $bidang?->id,
                    'description' => $desc,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]
            );

            // Loket standar tiap sub-bidang.
            foreach (['Loket Perizinan', 'Loket Pengaduan', 'Loket Informasi'] as $j => $loketName) {
                Loket::updateOrCreate(
                    ['name' => $loketName, 'sub_bidang_id' => $sub->id],
                    ['is_active' => true, 'sort_order' => $j + 1]
                );
            }
        }
    }
}
