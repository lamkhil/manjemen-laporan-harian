<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gratifikasi_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Denormalisasi penempatan pegawai saat mengisi → dipakai untuk scope koordinator.
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->foreignId('sub_bidang_id')->nullable()->constrained('sub_bidangs')->nullOnDelete();

            // Inti survei: apakah ada penerimaan gratifikasi pada periode ini.
            $table->boolean('ada_gratifikasi')->default(false);

            // Rincian (diisi bila ada gratifikasi).
            $table->string('bentuk')->nullable();          // uang, barang, fasilitas, dll
            $table->bigInteger('nilai')->nullable();        // estimasi nilai (Rp)
            $table->string('pemberi')->nullable();          // nama/instansi pemberi
            $table->string('hubungan')->nullable();         // hubungan dengan pemberi
            $table->string('lokasi')->nullable();           // tempat kejadian
            $table->date('tanggal_penerimaan')->nullable(); // tanggal kejadian
            $table->longText('uraian')->nullable();         // uraian peristiwa
            $table->string('tindakan')->nullable();         // tindak lanjut

            // Periode: tanggal pengisian & Senin awal pekan (untuk kepatuhan mingguan).
            $table->date('survey_date');
            $table->date('period_week')->index();

            $table->timestamps();

            $table->index(['user_id', 'period_week']);
            $table->index('bidang_id');
            $table->index('sub_bidang_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gratifikasi_surveys');
    }
};
