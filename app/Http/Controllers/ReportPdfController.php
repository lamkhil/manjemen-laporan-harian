<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\JenisLayanan;
use App\Models\Loket;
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
                // Keterangan proses (per aktor) diambil dari catatan tiap aktivitas.
                'keterangan' => $g->pluck('notes')->map(fn ($n) => trim((string) $n))->filter()->unique()->implode('; '),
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
        $admin = (bool) $user?->isAdmin();

        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        // ── Master (selalu ditampilkan walau 0) ──
        // Unit: admin lihat semua; non-admin hanya unitnya sendiri.
        $bidangs = Bidang::where('is_active', true)
            ->when(! $admin, fn ($q) => $q->where('id', $user?->bidang_id))
            ->orderBy('sort_order')->orderBy('name')
            ->get();
        $bidangIds = $bidangs->pluck('id');

        $subsByBidang = SubBidang::where('is_active', true)
            ->whereIn('bidang_id', $bidangIds)
            ->orderBy('sort_order')->orderBy('name')
            ->get()->groupBy('bidang_id');

        $loketsBySub = Loket::where('is_active', true)
            ->whereIn('sub_bidang_id', $subsByBidang->collapse()->pluck('id'))
            ->orderBy('sort_order')->orderBy('name')
            ->get()->groupBy('sub_bidang_id');

        // Jenis layanan master per unit (induk saja): pisahkan perizinan & "Verifikasi Berkas".
        $jlByBidang = JenisLayanan::where('is_active', true)
            ->whereNull('parent_id')
            ->whereIn('bidang_id', $bidangIds)
            ->with('category:id,name,is_perizinan')
            ->orderBy('sort_order')->orderBy('name')
            ->get()->groupBy('bidang_id');

        // ── Data periode (ter-scope) ──
        $reports = Report::query()
            ->with([
                'items.category:id,name,is_perizinan',
                'items.loket:id,name',
                'items.jenisLayanan:id,name,parent_id',
                'items.jenisLayanan.parent:id,name',
            ])
            ->when(! $admin, fn ($q) => $q->where('user_id', $user->id))
            ->whereBetween('report_date', [$from->toDateString(), $to->toDateString()])
            ->get();
        $itemsByBidang = $reports->groupBy('bidang_id')->map(fn ($rs) => $rs->flatMap->items);

        // Pemetaan item ke jenis layanan induk (roll-up anak → induk).
        $parentId = fn ($i) => $i->jenisLayanan?->parent_id ?: $i->jenis_layanan_id;

        $units = $bidangs->map(function ($bidang) use ($subsByBidang, $loketsBySub, $jlByBidang, $itemsByBidang, $parentId) {
            $unitItems = $itemsByBidang->get($bidang->id, collect());
            // Hanya laporkan unit yang ada laporannya pada periode ini.
            if ($unitItems->isEmpty()) {
                return null;
            }
            $loketItems = $unitItems->filter(fn ($i) => $i->loket_id);
            $nonLoket = $unitItems->reject(fn ($i) => $i->loket_id);

            // Sub unit: hanya yang ada datanya; tetap menampilkan SEMUA loket aktifnya (incl 0).
            $subWithData = $loketItems->pluck('sub_bidang_id')->filter()->unique()->all();
            $subs = ($subsByBidang->get($bidang->id, collect()))
                ->filter(fn ($sub) => in_array($sub->id, $subWithData))
                ->map(function ($sub) use ($loketsBySub, $loketItems) {
                $subItems = $loketItems->where('sub_bidang_id', $sub->id);
                $cnt = $subItems->groupBy('loket_id')->map(fn ($g) => (int) $g->sum('jumlah'));
                $masterLokets = $loketsBySub->get($sub->id, collect());
                $lokets = collect();
                $seen = [];
                foreach ($masterLokets as $lk) {
                    $lokets->push(['name' => $lk->name, 'count' => (int) ($cnt[$lk->id] ?? 0)]);
                    $seen[$lk->id] = true;
                }
                foreach ($subItems->whereNotNull('loket_id')->groupBy('loket_id') as $lid => $g) {
                    if (! isset($seen[$lid])) {
                        $lokets->push(['name' => $g->first()->loket?->name ?: 'Loket', 'count' => (int) $g->sum('jumlah')]);
                    }
                }

                return [
                    'name' => $sub->name,
                    'lokets' => $lokets->values(),
                    'loket_total' => (int) $subItems->sum('jumlah'),
                ];
            })->values();

            // ── Blok Layanan Unit (independen dari sub) ──
            $jlMaster = $jlByBidang->get($bidang->id, collect());

            // Tabel perizinan: hanya bila unit punya item perizinan; saat tampil, enumerasi SEMUA jenis layanan perizinan (incl 0).
            $perizSource = $nonLoket->filter(fn ($i) => $i->category?->is_perizinan);
            $perizItems = $perizSource->groupBy($parentId);
            $perizinan = $perizSource->isEmpty() ? collect() : $jlMaster->filter(fn ($j) => $j->category?->is_perizinan)->map(function ($j) use ($perizItems) {
                $g = $perizItems->get($j->id, collect());

                return [
                    'name' => $j->name,
                    'berkas_masuk' => (int) $g->sum('berkas_masuk'),
                    'perlu_perbaikan' => (int) $g->sum('perlu_perbaikan'),
                    'proses' => (int) $g->sum('proses'),
                    'selesai' => (int) $g->sum('selesai'),
                    'keterangan' => $g->pluck('notes')->map(fn ($n) => trim((string) $n))->filter()->unique()->implode('; '),
                ];
            })->values();

            // Rekap Jenis Layanan/Keperluan unit: hanya bila ada datanya; saat tampil, enumerasi "Verifikasi Berkas" (incl 0) + sisanya.
            $nonPeriz = $nonLoket->reject(fn ($i) => $i->category?->is_perizinan);
            $jenis = collect();
            if ($nonPeriz->isNotEmpty()) {
                $byParent = $nonPeriz->groupBy($parentId);
                $verifJl = $jlMaster->filter(fn ($j) => $j->category && ! $j->category->is_perizinan && $j->category->name === 'Verifikasi Berkas');
                $used = [];
                foreach ($verifJl as $j) {
                    $jenis->push(['name' => $j->name, 'count' => (int) ($byParent->get($j->id, collect())->sum('jumlah'))]);
                    $used[$j->id] = true;
                }
                // Item non-perizinan lain yang ada datanya (mis. kegiatan), dikelompokkan per jenis layanan/keperluan.
                $rest = $nonPeriz->reject(fn ($i) => isset($used[$parentId($i)]))
                    ->groupBy(fn ($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: ($i->purpose ?: '—'))
                    ->map(fn ($g, $name) => ['name' => $name, 'count' => (int) $g->sum('jumlah')])
                    ->sortByDesc('count');
                foreach ($rest as $r) {
                    $jenis->push($r);
                }
            }

            return [
                'name' => $bidang->name,
                'subs' => $subs,
                'jenis' => $jenis->values(),
                'jenis_total' => (int) $nonPeriz->sum('jumlah'),
                'perizinan' => $perizinan,
            ];
        })->filter()->values();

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
            'units' => $units,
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
        // Varian "unit + sub": tampilkan juga breakdown per sub bidang.
        $withSub = $request->boolean('with_sub');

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
        $bySubBidang = $pemohonItems->groupBy(fn ($i) => $i->subBidang?->name ?: '— Tanpa Sub Bidang —')->map(fn ($g) => $g->sum('jumlah'))->sortDesc();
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
            'with_sub' => $withSub,
            'period_label' => $from->equalTo($to) ? $fmt($from) : ($fmt($from) . ' s.d. ' . $fmt($to)),
            'reports' => $reports,
            'all_items' => $allItems,
            'by_loket' => $byLoket,
            'by_sub_bidang' => $bySubBidang,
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
