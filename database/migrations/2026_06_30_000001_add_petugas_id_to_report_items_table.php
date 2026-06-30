<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_items', function (Blueprint $table) {
            // Petugas pelayanan yang menangani aktivitas (default = pembuat laporan).
            $table->foreignId('petugas_id')->nullable()->after('report_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('report_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('petugas_id');
        });
    }
};
