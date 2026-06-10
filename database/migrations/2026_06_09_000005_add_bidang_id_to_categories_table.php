<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kategori bisa dilingkup ke unit/sub-bidang (keduanya null = global, berlaku semua unit).
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('bidang_id')->nullable()->after('id')->constrained('bidangs')->nullOnDelete();
            $table->foreignId('sub_bidang_id')->nullable()->after('bidang_id')->constrained('sub_bidangs')->nullOnDelete();
            $table->index('bidang_id');
            $table->index('sub_bidang_id');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sub_bidang_id');
            $table->dropConstrainedForeignId('bidang_id');
        });
    }
};
