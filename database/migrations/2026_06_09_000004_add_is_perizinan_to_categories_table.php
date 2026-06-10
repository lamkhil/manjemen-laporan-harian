<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penanda kategori "Perizinan (Proses Verifikasi Teknis)" — memunculkan input 4 tahap.
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_perizinan')->default(false)->after('is_service');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_perizinan');
        });
    }
};
