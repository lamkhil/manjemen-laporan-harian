<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyesuaikan tabel survei gratifikasi ke skema resmi 10 pertanyaan.
 * Kolom existing yang di-reuse: ada_gratifikasi (Q1), bentuk (Q3),
 * pemberi (repurpose jadi kategori Q4). Kolom detail lama (nilai, hubungan,
 * lokasi, tanggal_penerimaan, uraian) dipertahankan sebagai isian opsional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gratifikasi_surveys', function (Blueprint $table) {
            $table->string('frekuensi')->nullable()->after('ada_gratifikasi');     // Q2
            $table->string('bentuk_lain')->nullable()->after('bentuk');            // Q3 "Lainnya"
            $table->string('pemberi_lain')->nullable()->after('pemberi');          // Q4 "Lainnya"
            $table->string('pemberi_nama')->nullable()->after('pemberi_lain');     // detail opsional
            $table->string('tujuan')->nullable()->after('pemberi_nama');           // Q5
            $table->string('tujuan_lain')->nullable()->after('tujuan');            // Q5 "Lainnya"
            $table->string('nilai_perkiraan')->nullable()->after('tujuan_lain');   // Q6 (rentang)
            $table->boolean('sudah_dilaporkan')->nullable()->after('uraian');      // Q7
            $table->string('dilaporkan_kepada')->nullable()->after('sudah_dilaporkan');       // Q8a
            $table->string('dilaporkan_kepada_lain')->nullable()->after('dilaporkan_kepada'); // Q8a "Lainnya"
            $table->string('waktu_pelaporan')->nullable()->after('dilaporkan_kepada_lain');   // Q9a
            $table->string('alasan_belum_lapor')->nullable()->after('waktu_pelaporan');       // Q8b
            $table->string('alasan_belum_lapor_lain')->nullable()->after('alasan_belum_lapor'); // Q8b "Lainnya"
            $table->string('status_pemberian')->nullable()->after('alasan_belum_lapor_lain'); // Q9b
            $table->longText('saran')->nullable()->after('status_pemberian');      // Q10

            $table->dropColumn('tindakan'); // digantikan alur pelaporan Q7–Q9
        });
    }

    public function down(): void
    {
        Schema::table('gratifikasi_surveys', function (Blueprint $table) {
            $table->string('tindakan')->nullable();

            $table->dropColumn([
                'frekuensi', 'bentuk_lain', 'pemberi_lain', 'pemberi_nama',
                'tujuan', 'tujuan_lain', 'nilai_perkiraan', 'sudah_dilaporkan',
                'dilaporkan_kepada', 'dilaporkan_kepada_lain', 'waktu_pelaporan',
                'alasan_belum_lapor', 'alasan_belum_lapor_lain', 'status_pemberian', 'saran',
            ]);
        });
    }
};
