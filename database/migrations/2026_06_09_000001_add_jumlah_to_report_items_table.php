<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jumlah pemohon untuk satu entri. Default 1 = perilaku lama (satu baris = satu pemohon),
        // sehingga SUM(jumlah) == count(*) untuk semua data yang sudah ada. Aditif & non-destruktif.
        Schema::table('report_items', function (Blueprint $table) {
            $table->unsignedInteger('jumlah')->default(1)->after('jenis_layanan_id');
        });
    }

    public function down(): void
    {
        Schema::table('report_items', function (Blueprint $table) {
            $table->dropColumn('jumlah');
        });
    }
};
