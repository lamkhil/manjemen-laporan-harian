<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SubBidang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ReportPdfController extends Controller
{
    public function preview(Request $request, Report $report): Response
    {
        $this->authorizeAccess($request, $report);

        $data = $this->payload($report);

        return response()->view('pdf.report', $data);
    }

    public function download(Request $request, Report $report): Response
    {
        $this->authorizeAccess($request, $report);

        $data = $this->payload($report);

        $pdf = Pdf::loadView('pdf.report', $data)
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $name = 'laporan-' . $report->report_date->format('Y-m-d') . '-' . $report->id . '.pdf';

        return $pdf->stream($name);
    }

    protected function payload(Report $report): array
    {
        $report->load([
            'user',
            'category',
            'items.category',
            'items.subBidang:id,name',
            'items.loket:id,name',
            'items.photos',
        ]);

        $items = $report->items;
        $totalItems = (int) $items->sum('jumlah');
        $violations = (int) ($report->violations_count ?? 0);
        $locations = $items->pluck('location')->filter()->unique()->count();
        $isService = (bool) ($report->category?->is_service);

        $bySlug = $items->groupBy(fn ($i) => $i->category?->slug);
        $pkl = (int) $bySlug->get('penertiban-pedagang-liar', collect())->sum('jumlah');
        $baliho = (int) $bySlug->get('baliho-banner-liar', collect())->sum('jumlah');

        $byCategory = $items->groupBy(fn ($i) => $i->category?->name ?? '-')
            ->map(fn ($g) => $g->sum('jumlah'))
            ->sortDesc();

        $top = $byCategory->keys()->first() ?? '-';

        $maxCat = $byCategory->values()->max() ?: 1;
        $catBars = $byCategory->take(8)->map(fn ($count, $name) => [
            'name' => $name,
            'count' => $count,
            'pct' => max(6, intval($count / $maxCat * 100)),
        ])->values();

        $violationPct = $totalItems > 0 ? intval(round($violations / $totalItems * 100)) : 0;

        $hari = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $d = $report->report_date instanceof Carbon ? $report->report_date : Carbon::parse($report->report_date);
        $tanggalLabel = sprintf(
            'Hari %s, tanggal %d %s %d',
            $hari[$d->format('l')] ?? $d->format('l'),
            $d->day,
            $bulan[$d->month] ?? $d->format('F'),
            $d->year,
        );

        $jam = '';
        if ($report->time_start || $report->time_end) {
            $jam = ' Pukul ' . substr((string) $report->time_start, 0, 5) . ' - ' . substr((string) $report->time_end, 0, 5);
        }

        $male = (int) $items->where('gender', 'L')->sum('jumlah');
        $female = (int) $items->where('gender', 'P')->sum('jumlah');
        $companies = $items->pluck('company')->filter()->unique()->count();
        $byPurpose = $items->groupBy(fn ($i) => $i->purpose ?: '-')
            ->map(fn ($g) => $g->sum('jumlah'))
            ->sortDesc();
        $byLoket = $items->groupBy(fn ($i) => $i->loket?->name ?: '-')
            ->map(fn ($g) => $g->sum('jumlah'))
            ->sortDesc();
        $maxPurpose = $byPurpose->values()->max() ?: 1;
        $purposeBars = $byPurpose->take(8)->map(fn ($count, $name) => [
            'name' => $name,
            'count' => $count,
            'pct' => max(6, intval($count / $maxPurpose * 100)),
        ])->values();

        return [
            'report' => $report,
            'items' => $items,
            'is_service' => $isService,
            'stats' => [
                'total_items' => $totalItems,
                'violations' => $violations,
                'locations' => $locations,
                'top_activity' => $top,
                'pkl' => $pkl,
                'baliho' => $baliho,
                'violation_pct' => $violationPct,
                'male' => $male,
                'female' => $female,
                'companies' => $companies,
                'by_loket' => $byLoket,
                'top_purpose' => $byPurpose->keys()->first() ?? '-',
            ],
            'cat_bars' => $catBars,
            'purpose_bars' => $purposeBars,
            'tanggal_label' => $tanggalLabel,
            'jam_label' => $jam,
        ];
    }

    protected function authorizeAccess(Request $request, Report $report): void
    {
        $user = $request->user();
        if ($user?->isAdmin()) {
            return;
        }
        abort_unless($report->user_id === $user?->id, 403);
    }

    /**
     * Rekap funnel proses verifikasi teknis (perizinan) per jenis layanan,
     * di-roll-up ke induk. Mengembalikan koleksi array siap-render.
     */
    protected function funnelByLayanan($items)
    {
        return $items
            ->filter(fn ($i) => $i->category?->is_perizinan)
            ->groupBy(fn ($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: '— Tanpa Layanan —')
            ->map(fn ($g, $name) => [
                'name' => $name,
                'berkas_masuk' => (int) $g->sum('berkas_masuk'),
                'perlu_perbaikan' => (int) $g->sum('perlu_perbaikan'),
                'proses' => (int) $g->sum('proses'),
                'selesai' => (int) $g->sum('selesai'),
            ])
            ->sortByDesc('berkas_masuk')
            ->values();
    }

    public function rekapPreview(Request $request): Response
    {
        $data = $this->rekapPayload($request);
        return response()->view('pdf.rekap', $data);
    }

    public function rekapDownload(Request $request): Response
    {
        $data = $this->rekapPayload($request);
        $pdf = Pdf::loadView('pdf.rekap', $data)
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "rekap-harian-$from.pdf" : "rekap-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    protected function rekapPayload(Request $request): array
    {
        $user = $request->user();

        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $reports = Report::query()
            ->with([
                'user:id,name',
                'bidang:id,name',
                'category:id,name,is_service,is_violation',
                'items.category',
                'items.loket:id,name',
                'items.subBidang:id,name',
                'items.jenisLayanan:id,name,parent_id',
                'items.jenisLayanan.parent:id,name',
                'items.photos',
            ])
            // Non-admin: hanya laporan miliknya sendiri.
            ->when(! $user?->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->whereBetween('report_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('report_date')
            ->orderBy('bidang_id')
            ->orderBy('id')
            ->get();

        $byBidang = $reports->groupBy(fn ($r) => $r->bidang?->name ?? '— Tanpa Bidang —');

        $totalReports = $reports->count();
        $totalItems = (int) $reports->sum(fn ($r) => $r->items->reject(fn ($i) => $i->category?->is_perizinan)->sum('jumlah'));
        $totalViolations = $reports->sum('violations_count');
        $serviceReports = $reports->filter(fn ($r) => $r->category?->is_service)->count();
        $byPerizinan = $this->funnelByLayanan($reports->flatMap->items);

        $hari = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $fmt = fn (Carbon $d) => sprintf('%s, %d %s %d', $hari[$d->format('l')] ?? '', $d->day, $bulan[$d->month] ?? '', $d->year);

        return [
            'from' => $from,
            'to' => $to,
            'period_label' => $from->equalTo($to) ? $fmt($from) : ($fmt($from) . ' s.d. ' . $fmt($to)),
            'reports' => $reports,
            'by_bidang' => $byBidang,
            'by_perizinan' => $byPerizinan,
            'totals' => [
                'reports' => $totalReports,
                'items' => $totalItems,
                'violations' => $totalViolations,
                'service' => $serviceReports,
            ],
        ];
    }

    public function rekapBidangPreview(Request $request, Bidang $bidang): Response
    {
        $data = $this->rekapBidangPayload($request, $bidang);
        return response()->view('pdf.rekap_bidang', $data);
    }

    public function rekapBidangDownload(Request $request, Bidang $bidang): Response
    {
        $data = $this->rekapBidangPayload($request, $bidang);
        $pdf = Pdf::loadView('pdf.rekap_bidang', $data)
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $slug = Str::slug($bidang->name);
        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "rekap-$slug-$from.pdf" : "rekap-$slug-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    protected function rekapBidangPayload(Request $request, Bidang $bidang): array
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');

        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $reports = Report::query()
            ->with([
                'user:id,name',
                'category:id,name,is_service,is_violation',
                'items.category',
                'items.loket:id,name',
                'items.subBidang:id,name',
                'items.jenisLayanan:id,name,parent_id',
                'items.jenisLayanan.parent:id,name',
                'items.photos',
            ])
            ->where('bidang_id', $bidang->id)
            ->whereBetween('report_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('report_date')
            ->orderBy('id')
            ->get();

        $allItems = $reports->flatMap->items;
        // Pisahkan entri perizinan (funnel) dari statistik pemohon.
        $pemohonItems = $allItems->reject(fn ($i) => $i->category?->is_perizinan);

        $byLoket = $pemohonItems->groupBy(fn ($i) => $i->loket?->name ?: '-')->map(fn ($g) => $g->sum('jumlah'))->sortDesc();
        // Roll-up ke induk jenis layanan bila ada (mis. KTP/KEPENDUDUKAN → DISPENDUKCAPIL).
        $byJenis = $pemohonItems->groupBy(fn ($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: ($i->purpose ?: '-'))->map(fn ($g) => $g->sum('jumlah'))->sortDesc();
        $byCategory = $reports->groupBy(fn ($r) => $r->category?->name ?: '-');

        $totalItems = (int) $pemohonItems->sum('jumlah');
        $totalViolations = $reports->sum('violations_count');
        $byPerizinan = $this->funnelByLayanan($allItems);

        $hari = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $fmt = fn (Carbon $d) => sprintf('%s, %d %s %d', $hari[$d->format('l')] ?? '', $d->day, $bulan[$d->month] ?? '', $d->year);

        return [
            'bidang' => $bidang,
            'from' => $from,
            'to' => $to,
            'period_label' => $from->equalTo($to) ? $fmt($from) : ($fmt($from) . ' s.d. ' . $fmt($to)),
            'reports' => $reports,
            'all_items' => $allItems,
            'by_loket' => $byLoket,
            'by_jenis' => $byJenis,
            'by_category' => $byCategory,
            'by_perizinan' => $byPerizinan,
            'totals' => [
                'items' => $totalItems,
                'violations' => $totalViolations,
                'reports' => $reports->count(),
            ],
        ];
    }

    public function rekapSubBidangPreview(Request $request, SubBidang $subBidang): Response
    {
        $data = $this->rekapSubBidangPayload($request, $subBidang);

        return response()->view('pdf.rekap_sub_bidang', $data);
    }

    public function rekapSubBidangDownload(Request $request, SubBidang $subBidang): Response
    {
        $data = $this->rekapSubBidangPayload($request, $subBidang);
        $pdf = Pdf::loadView('pdf.rekap_sub_bidang', $data)
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $slug = Str::slug($subBidang->name);
        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "rekap-$slug-$from.pdf" : "rekap-$slug-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    protected function rekapSubBidangPayload(Request $request, SubBidang $subBidang): array
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');

        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        // Sub bidang ada di report_items (bukan reports), jadi di-scope lewat item.
        $items = ReportItem::query()
            ->where('sub_bidang_id', $subBidang->id)
            ->whereHas('report', fn ($q) => $q->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with([
                'report:id,report_date,user_id,violations_count',
                'report.user:id,name',
                'category:id,name,is_service,is_perizinan',
                'loket:id,name',
                'jenisLayanan:id,name,parent_id',
                'jenisLayanan.parent:id,name',
                'photos',
            ])
            ->get()
            ->sortBy(fn ($i) => $i->report?->report_date)
            ->values();

        $pemohonItems = $items->reject(fn ($i) => $i->category?->is_perizinan);
        $byLoket = $pemohonItems->groupBy(fn ($i) => $i->loket?->name ?: '-')->map(fn ($g) => $g->sum('jumlah'))->sortDesc();
        $byJenis = $pemohonItems->groupBy(fn ($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: ($i->purpose ?: '-'))->map(fn ($g) => $g->sum('jumlah'))->sortDesc();
        $byPerizinan = $this->funnelByLayanan($items);
        $totalViolations = $items->pluck('report')->filter()->unique('id')->sum('violations_count');

        $hari = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $fmt = fn (Carbon $d) => sprintf('%s, %d %s %d', $hari[$d->format('l')] ?? '', $d->day, $bulan[$d->month] ?? '', $d->year);

        return [
            'sub_bidang' => $subBidang->load('bidang:id,name'),
            'from' => $from,
            'to' => $to,
            'period_label' => $from->equalTo($to) ? $fmt($from) : ($fmt($from) . ' s.d. ' . $fmt($to)),
            'items' => $items,
            'by_loket' => $byLoket,
            'by_jenis' => $byJenis,
            'by_perizinan' => $byPerizinan,
            'totals' => [
                'items' => (int) $pemohonItems->sum('jumlah'),
                'violations' => $totalViolations,
            ],
        ];
    }
}
