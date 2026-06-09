<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('nip', 'admin')->orWhere('email', 'admin@dpmptsp-surabaya.my.id')->first();
        if ($admin) {
            $admin->update([
                'name' => 'Administrator',
                'nip' => 'admin',
                'email' => 'admin@dpmptsp-surabaya.my.id',
                'password' => Hash::make('admin'),
                'role' => 'admin',
            ]);
        } else {
            User::create([
                'name' => 'Administrator',
                'nip' => 'admin',
                'email' => 'admin@dpmptsp-surabaya.my.id',
                'password' => Hash::make('admin'),
                'role' => 'admin',
            ]);
        }

        User::updateOrCreate(
            ['email' => 'user@dpmptsp-surabaya.my.id'],
            [
                'name' => 'Petugas DPMPTSP',
                'nip' => '198505152010012003',
                'password' => Hash::make('user123'),
                'role' => 'staff',
            ]
        );

        // Urutan penting: kategori & bidang dulu, lalu sub-bidang, lalu jenis layanan.
        $this->call(CategorySeeder::class);
        $this->call(BidangSeeder::class);
        $this->call(SubBidangSeeder::class);
        $this->call(JenisLayananSeeder::class);
        $this->call(DemoPelayananSeeder::class);
    }
}
