<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_layanans', function (Blueprint $table) {
            // inherit = ikut kategori; global / bidang / sub_bidang = cakupan sendiri (pivot).
            $table->string('scope_level', 16)->default('inherit')->after('sub_bidang_id');
        });

        // Backfill aditif dari kolom tunggal lama (tidak menghapus kolom lama).
        foreach (DB::table('jenis_layanans')->get(['id', 'bidang_id', 'sub_bidang_id']) as $jl) {
            if (! empty($jl->sub_bidang_id)) {
                DB::table('jenis_layanans')->where('id', $jl->id)->update(['scope_level' => 'sub_bidang']);
                DB::table('jenis_layanan_sub_bidang')->insertOrIgnore([
                    'jenis_layanan_id' => $jl->id,
                    'sub_bidang_id' => $jl->sub_bidang_id,
                ]);
            } elseif (! empty($jl->bidang_id)) {
                DB::table('jenis_layanans')->where('id', $jl->id)->update(['scope_level' => 'bidang']);
                DB::table('jenis_layanan_bidang')->insertOrIgnore([
                    'jenis_layanan_id' => $jl->id,
                    'bidang_id' => $jl->bidang_id,
                ]);
            } else {
                // Tanpa cakupan sendiri → ikut kategori (atau global bila tak berkategori).
                DB::table('jenis_layanans')->where('id', $jl->id)->update(['scope_level' => 'inherit']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('jenis_layanans', function (Blueprint $table) {
            $table->dropColumn('scope_level');
        });
    }
};
