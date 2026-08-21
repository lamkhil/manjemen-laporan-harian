<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $user = $request->user();

        $reportsQ = Report::query();
        $itemsQ = ReportItem::query();

        if ($from) {
            $reportsQ->whereDate('report_date', '>=', $from);
            $itemsQ->whereHas('report', fn ($q) => $q->whereDate('report_date', '>=', $from));
        }
        if ($to) {
            $reportsQ->whereDate('report_date', '<=', $to);
            $itemsQ->whereHas('report', fn ($q) => $q->whereDate('report_date', '<=', $to));
        }
        // Statistik/rekap menampilkan data lintas unit untuk semua pengguna.
        // (Pembatasan per-unit hanya berlaku di daftar Aktivitas.)

        // Item perizinan (funnel proses verifikasi teknis) dipisah dari statistik "pemohon".
        $perizinanQ = (clone $itemsQ)->whereHas('category', fn ($q) => $q->where('is_perizinan', true));
        $itemsQ->whereHas('category', fn ($q) => $q->where('is_perizinan', false));

        $totalReports = (clone $reportsQ)->count();
        // "Total Pemohon" = jumlah seluruh pemohon (entri rekap-cepat dihitung sesuai jumlahnya).
        // Default kolom jumlah=1 ⇒ untuk data lama SUM(jumlah) == count(*).
        $totalItems = (int) (clone $itemsQ)->sum('jumlah');
        // "Total Pelanggaran" = SUM kolom jumlah pelanggaran yang diisi petugas pada laporan
        // (reports.violations_count), BUKAN jumlah baris kategori ber-is_violation — satu
        // kunjungan pengawasan belum tentu menemukan pelanggaran. Definisi ini sengaja
        // disamakan dengan PDF Rekap (ReportPdfController).
        $totalViolations = (int) (clone $reportsQ)->sum('violations_count');

        $byCategory = (clone $itemsQ)
            ->selectRaw('category_id, SUM(jumlah) as total')
            ->groupBy('category_id')
            ->with('category:id,name,color')
            ->orderByDesc('total')
            ->get();

        $byDate = (clone $reportsQ)
            ->selectRaw('report_date, count(*) as total')
            ->groupBy('report_date')
            ->orderBy('report_date')
            ->get();

        // Per Unit (Bidang) — lewat report.bidang_id.
        $byBidang = (clone $itemsQ)
            ->join('reports', 'report_items.report_id', '=', 'reports.id')
            ->join('bidangs', 'reports.bidang_id', '=', 'bidangs.id')
            ->selectRaw('bidangs.name as name, SUM(report_items.jumlah) as total')
            ->groupBy('bidangs.id', 'bidangs.name')
            ->orderByDesc('total')
            ->get();

        // Per Sub Bidang.
        $bySubBidang = (clone $itemsQ)
            ->join('sub_bidangs', 'report_items.sub_bidang_id', '=', 'sub_bidangs.id')
            ->selectRaw('sub_bidangs.name as name, SUM(report_items.jumlah) as total')
            ->groupBy('sub_bidangs.id', 'sub_bidangs.name')
            ->orderByDesc('total')
            ->get();

        // Top Jenis Layanan — sub di-roll-up ke induknya (COALESCE), jumlah dijumlahkan.
        $byJenisLayanan = (clone $itemsQ)
            ->join('jenis_layanans as jl', 'report_items.jenis_layanan_id', '=', 'jl.id')
            ->leftJoin('jenis_layanans as p', 'jl.parent_id', '=', 'p.id')
            ->selectRaw('COALESCE(p.id, jl.id) as id, COALESCE(p.name, jl.name) as name, SUM(report_items.jumlah) as total')
            ->groupByRaw('COALESCE(p.id, jl.id), COALESCE(p.name, jl.name)')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        // Gender pemohon (hanya entri detail; rekap-cepat tanpa gender tidak masuk).
        $byGender = (clone $itemsQ)
            ->whereNotNull('gender')
            ->selectRaw('gender, SUM(jumlah) as total')
            ->groupBy('gender')
            ->get();

        // Rekap Proses Verifikasi Teknis (perizinan) per jenis layanan — di-roll-up ke induk.
        $byPerizinan = (clone $perizinanQ)
            ->leftJoin('jenis_layanans as jl', 'report_items.jenis_layanan_id', '=', 'jl.id')
            ->leftJoin('jenis_layanans as p', 'jl.parent_id', '=', 'p.id')
            ->selectRaw(
                "COALESCE(p.name, jl.name, '— Tanpa Layanan —') as name, "
                .'COALESCE(SUM(report_items.berkas_masuk),0) as berkas_masuk, '
                .'COALESCE(SUM(report_items.perlu_perbaikan),0) as perlu_perbaikan, '
                .'COALESCE(SUM(report_items.proses),0) as proses, '
                .'COALESCE(SUM(report_items.selesai),0) as selesai'
            )
            ->groupByRaw("COALESCE(p.name, jl.name, '— Tanpa Layanan —')")
            ->orderByDesc('berkas_masuk')
            ->get();

        return response()->json([
            'total_reports' => $totalReports,
            'total_items' => $totalItems,
            'total_violations' => $totalViolations,
            'by_category' => $byCategory,
            'by_date' => $byDate,
            'by_bidang' => $byBidang,
            'by_sub_bidang' => $bySubBidang,
            'by_jenis_layanan' => $byJenisLayanan,
            'by_gender' => $byGender,
            'by_perizinan' => $byPerizinan,
        ]);
    }
}
