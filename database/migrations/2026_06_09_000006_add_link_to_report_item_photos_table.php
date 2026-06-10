<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lampiran kini bisa berupa: foto, file dokumen, atau link eksternal (mis. Google Drive).
        Schema::table('report_item_photos', function (Blueprint $table) {
            $table->string('link', 1024)->nullable()->after('path');
            $table->string('path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('report_item_photos', function (Blueprint $table) {
            $table->dropColumn('link');
        });
    }
};
