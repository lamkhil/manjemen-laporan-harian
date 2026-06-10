<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tahap proses verifikasi teknis perizinan (rekap PTSP) — per jenis layanan.
        // Nullable: hanya terisi untuk entri kategori perizinan. Aditif & non-destruktif.
        Schema::table('report_items', function (Blueprint $table) {
            $table->unsignedInteger('berkas_masuk')->nullable()->after('jumlah');
            $table->unsignedInteger('perlu_perbaikan')->nullable()->after('berkas_masuk');
            $table->unsignedInteger('proses')->nullable()->after('perlu_perbaikan');
            $table->unsignedInteger('selesai')->nullable()->after('proses');
        });
    }

    public function down(): void
    {
        Schema::table('report_items', function (Blueprint $table) {
            $table->dropColumn(['berkas_masuk', 'perlu_perbaikan', 'proses', 'selesai']);
        });
    }
};
