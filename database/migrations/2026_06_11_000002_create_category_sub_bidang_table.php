<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_sub_bidang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('sub_bidang_id')->constrained('sub_bidangs')->cascadeOnDelete();
            $table->unique(['category_id', 'sub_bidang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_sub_bidang');
    }
};
