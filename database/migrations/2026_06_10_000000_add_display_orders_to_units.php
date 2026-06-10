<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Urutan tampilan per-unit (override) untuk kategori/jenis layanan/loket.
        // Bentuk: { "category": [id,...], "jenis_layanan": [id,...], "loket": [id,...] }.
        // Tidak mengubah sort_order asli item → unit lain tak terpengaruh. Aditif & nullable.
        Schema::table('bidangs', function (Blueprint $table) {
            $table->json('display_orders')->nullable()->after('sort_order');
        });
        Schema::table('sub_bidangs', function (Blueprint $table) {
            $table->json('display_orders')->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('bidangs', function (Blueprint $table) {
            $table->dropColumn('display_orders');
        });
        Schema::table('sub_bidangs', function (Blueprint $table) {
            $table->dropColumn('display_orders');
        });
    }
};
