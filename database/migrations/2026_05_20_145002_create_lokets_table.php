<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('sub_bidang_id')->nullable()->constrained('sub_bidangs')->nullOnDelete();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['name', 'sub_bidang_id']);
            $table->index('sub_bidang_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokets');
    }
};
