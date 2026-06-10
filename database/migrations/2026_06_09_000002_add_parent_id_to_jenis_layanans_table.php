<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hirarki induk→sub jenis layanan (mis. DISPENDUKCAPIL → KTP / KEPENDUDUKAN / YOB).
        // Self-reference nullable; semua baris lama tetap top-level (parent_id null). Aditif.
        Schema::table('jenis_layanans', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('category_id')->constrained('jenis_layanans')->nullOnDelete();
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::table('jenis_layanans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
