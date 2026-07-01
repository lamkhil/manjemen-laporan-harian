<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pesan WhatsApp terjadwal — sekali (tanggal+waktu) atau berulang (hari+waktu).
 * Boleh menyertakan gambar (opsional). Dikirim ke grup tujuan default atau grup
 * spesifik. Waktu disimpan/diproses dalam WIB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_messages', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('text')->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_mime')->nullable();
            $table->string('target_group_id')->nullable(); // null = grup tujuan default
            $table->string('target_group_name')->nullable();
            $table->string('schedule_type', 16)->default('once'); // once | recurring
            $table->timestamp('run_at')->nullable();  // untuk 'once' (instant UTC)
            $table->json('days')->nullable();          // untuk 'recurring' (0=Min..6=Sab)
            $table->string('time', 5)->nullable();     // untuk 'recurring' HH:MM WIB
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();

            $table->index(['enabled', 'schedule_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_messages');
    }
};
