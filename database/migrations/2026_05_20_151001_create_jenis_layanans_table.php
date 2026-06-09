<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jenis Layanan punya 3 tingkat cakupan, ditentukan kolom yang terisi:
        //   - keduanya null              => GLOBAL (berlaku semua unit)
        //   - bidang_id saja             => per-BIDANG/Unit
        //   - sub_bidang_id terisi       => SPESIFIK sub-bidang (mis. Klinik Investasi vs SPP Nambangan)
        Schema::create('jenis_layanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->cascadeOnDelete();
            $table->foreignId('sub_bidang_id')->nullable()->constrained('sub_bidangs')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['bidang_id', 'sub_bidang_id', 'name']);
            $table->index('bidang_id');
            $table->index('sub_bidang_id');
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_layanans');
    }
};
