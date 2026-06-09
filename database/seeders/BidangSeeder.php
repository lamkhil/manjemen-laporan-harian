<?php

namespace Database\Seeders;

use App\Models\Bidang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BidangSeeder extends Seeder
{
    public function run(): void
    {
        // 3 Unit utama DPMPTSP. (Jenis layanan & sub-bidang di-seed terpisah.)
        $bidangs = [
            ['Sekretariat', 'Unit Sekretariat'],
            ['Penanaman Modal', 'Unit Penanaman Modal (membawahi Klinik Investasi)'],
            ['PTSP', 'Unit PTSP (membawahi SPP)'],
        ];

        foreach ($bidangs as $i => [$name, $desc]) {
            Bidang::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'sort_order' => $i + 1, 'is_active' => true]
            );
        }
    }
}
