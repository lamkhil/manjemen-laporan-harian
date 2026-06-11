<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_layanan_sub_bidang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_layanan_id')->constrained('jenis_layanans')->cascadeOnDelete();
            $table->foreignId('sub_bidang_id')->constrained('sub_bidangs')->cascadeOnDelete();
            $table->unique(['jenis_layanan_id', 'sub_bidang_id'], 'jl_sub_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_layanan_sub_bidang');
    }
};
