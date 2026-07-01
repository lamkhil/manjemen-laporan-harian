<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Composite index untuk query mahal yang sering dijalankan:
 *
 *  - Sinkronisasi (sync:sipintar/website/takon/ga, tiap jam) & rekap mencari
 *    laporan per (category_id, tanggal). Karena report_date bertipe timestamp
 *    dan kode memakai whereDate() -> "report_date::date = ?", index biasa pada
 *    report_date tidak terpakai; dipakai EXPRESSION index (category_id, date).
 *
 *  - Dedup item sinkronisasi: report_items WHERE jenis_layanan_id = ? AND
 *    report_id IN (...) -> composite (jenis_layanan_id, report_id).
 *
 *  - Rekap menjumlahkan item per (report_id, sub_bidang_id) -> composite.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX IF NOT EXISTS reports_category_date_idx ON reports (category_id, (report_date::date))');
        DB::statement('CREATE INDEX IF NOT EXISTS report_items_jenis_report_idx ON report_items (jenis_layanan_id, report_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS report_items_report_sub_idx ON report_items (report_id, sub_bidang_id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS reports_category_date_idx');
        DB::statement('DROP INDEX IF EXISTS report_items_jenis_report_idx');
        DB::statement('DROP INDEX IF EXISTS report_items_report_sub_idx');
    }
};
