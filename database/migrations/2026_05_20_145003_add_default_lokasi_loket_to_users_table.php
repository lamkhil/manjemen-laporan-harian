<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('default_sub_bidang_id')->nullable()->after('jabatan')->constrained('sub_bidangs')->nullOnDelete();
            $table->foreignId('default_loket_id')->nullable()->after('default_sub_bidang_id')->constrained('lokets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_loket_id');
            $table->dropConstrainedForeignId('default_sub_bidang_id');
        });
    }
};
