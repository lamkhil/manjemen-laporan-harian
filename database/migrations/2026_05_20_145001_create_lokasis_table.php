<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sub Bidang (dulu "lokasi"): unit pelayanan di bawah sebuah Bidang/Unit.
        // FK bidang_id ditambahkan di migrasi 2026_05_20_151002 (setelah tabel bidangs dibuat).
        Schema::create('sub_bidangs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_bidangs');
    }
};
