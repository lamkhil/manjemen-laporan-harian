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

        // MppSeeder membangun ulang master (kategori, unit, sub-bidang, loket, jenis
        // layanan) agar sesuai data nyata MPP, lalu mengisi laporan Juni 2026.
        $this->call(MppSeeder::class);
    }
}
