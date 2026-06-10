<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penanda kategori "rekap jumlah" (mis. Kehadiran Pemohon MPP) —
        // form cukup pilih Jenis Layanan + isi jumlah; field pemohon disembunyikan.
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_count_only')->default(false)->after('is_perizinan');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_count_only');
        });
    }
};
