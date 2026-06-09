<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Kategori disederhanakan & universal. [name, color, is_violation, is_service]
        $rows = [
            ['Pelayanan',        '#0ea5e9', false, true ],
            ['Konsultasi',       '#6366f1', false, true ],
            ['Pengaduan',        '#f97316', false, true ],
            ['Kegiatan Lainnya', '#64748b', false, false],
        ];

        foreach ($rows as $i => [$name, $color, $isViolation, $isService]) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'color' => $color,
                    'is_violation' => $isViolation,
                    'is_service' => $isService,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
