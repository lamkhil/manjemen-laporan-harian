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
use Illuminate\Support\Facades\Artisan;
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

        $bySlug = $items->groupBy(fn($i) => $i->category?->slug);
        $pkl = (int) $bySlug->get('penertiban-pedagang-liar', collect())->sum('jumlah');
        $baliho = (int) $bySlug->get('baliho-banner-liar', collect())->sum('jumlah');

        $byCategory = $items->groupBy(fn($i) => $i->category?->name ?? '-')
            ->map(fn($g) => $g->sum('jumlah'))
            ->sortDesc();

        $top = $byCategory->keys()->first() ?? '-';

        $maxCat = $byCategory->values()->max() ?: 1;
        $catBars = $byCategory->take(8)->map(fn($count, $name) => [
            'name' => $name,
            'count' => $count,
            'pct' => max(6, intval($count / $maxCat * 100)),
        ])->values();

        $violationPct = $totalItems > 0 ? intval(round($violations / $totalItems * 100)) : 0;

        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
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
        $byPurpose = $items->groupBy(fn($i) => $i->purpose ?: '-')
            ->map(fn($g) => $g->sum('jumlah'))
            ->sortDesc();
        $byLoket = $items->groupBy(fn($i) => $i->loket?->name ?: '-')
            ->map(fn($g) => $g->sum('jumlah'))
            ->sortDesc();
        $maxPurpose = $byPurpose->values()->max() ?: 1;
        $purposeBars = $byPurpose->take(8)->map(fn($count, $name) => [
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
            ->filter(fn($i) => $i->category?->is_perizinan)
            ->groupBy(fn($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: '— Tanpa Layanan —')
            ->map(fn($g, $name) => [
                'name' => $name,
                'berkas_masuk' => (int) $g->sum('berkas_masuk'),
                'perlu_perbaikan' => (int) $g->sum('perlu_perbaikan'),
                'proses' => (int) $g->sum('proses'),
                'selesai' => (int) $g->sum('selesai'),
                // Keterangan proses (per aktor) diambil dari catatan tiap aktivitas.
                'keterangan' => $g->pluck('notes')->map(fn($n) => trim((string) $n))->filter()->unique()->implode('; '),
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

    /**
     * Rekap Semua: gabungan PDF seluruh kategori dalam satu file (satu render dompdf).
     * Urutan: Pengunjung SPP, Pengunjung MPP (Kehadiran), Klinik Investasi,
     * Pengunjung Online MPP, Verifikasi Teknis, Penanaman Modal.
     */
    public function rekapSemuaPreview(Request $request): Response
    {
        return response()->view('pdf.rekap_semua', $this->rekapSemuaPayload($request));
    }

    public function rekapSemuaDownload(Request $request): Response
    {
        $data = $this->rekapSemuaPayload($request);
        $pdf = Pdf::loadView('pdf.rekap_semua', $data)
            ->setPaper('a4', 'landscape')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $request->query('from');
        $to = $request->query('to');
        $name = ($from && $from === $to) ? "rekap-semua-$from.pdf" : "rekap-semua-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    /**
     * Kirim laporan PDF ke grup Telegram sekarang (on-demand), untuk tanggal
     * terpilih. Hanya admin. Menjalankan command report:telegram.
     */
    public function sendTelegram(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Hanya admin.');

        if ($request->input('type') === 'weekly') {
            // Rekap Semua mingguan: minggu ini (Senin–hari ini) atau minggu lalu (Senin–Minggu).
            $ref = Carbon::now('Asia/Jakarta');
            if ($request->input('week') === 'last') {
                $from = $ref->copy()->subWeek()->startOfWeek(Carbon::MONDAY);
                $to = $ref->copy()->subWeek()->endOfWeek(Carbon::SUNDAY);
            } else {
                $from = $ref->copy()->startOfWeek(Carbon::MONDAY);
                $to = $ref->copy();
            }
            $args = ['--weekly-only' => true, '--from' => $from->toDateString(), '--to' => $to->toDateString()];
        } else {
            $args = [
                '--date' => $request->input('date') ?: Carbon::now('Asia/Jakarta')->toDateString(),
                '--daily-only' => true,
            ];
        }

        // Tombol ini khusus Telegram; WhatsApp punya alur sendiri.
        $args['--channel'] = 'telegram';

        $code = Artisan::call('report:telegram', $args);
        $output = trim(Artisan::output());

        return response()->json([
            'ok' => $code === 0,
            'output' => $output,
        ], $code === 0 ? 200 : 500);
    }

    protected function rekapSemuaPayload(Request $request): array
    {
        // Klinik Investasi & SPP Pusat sudah tercakup di Pengunjung MPP (Kehadiran).
        // Maka: Klinik tidak ditampilkan terpisah, dan section SPP dikecualikan dari
        // "SPP Pusat" (lokasi SPP lain tetap tampil) agar tidak dobel.
        $kehadiran = $this->kehadiranPayload($request);
        $request->merge(['exclude_sub' => ['SPP Pusat']]);
        $spp = $this->pengunjungSppPayload($request);

        return [
            'range_label' => $kehadiran['range_label'] ?? '',
            'kehadiran' => $kehadiran,
            'spp' => $spp,
            'online' => $this->pengunjungOnlinePayload($request),
            'verifikasi' => $this->rekapVerifikasiPayload($request),
            'penanaman' => $this->penanamanModalListPayload($request),
        ];
    }

    public function rekapVerifikasiData(Request $request)
    {
        return response()->json($this->rekapVerifikasiPayload($request));
    }

    public function rekapVerifikasiPreview(Request $request): Response
    {
        $data = $this->rekapVerifikasiPayload($request);
        return response()->view('pdf.rekap_verifikasi', $data);
    }

    public function rekapVerifikasiDownload(Request $request): Response
    {
        $data = $this->rekapVerifikasiPayload($request);
        $pdf = Pdf::loadView('pdf.rekap_verifikasi', $data)
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "verifikasi-teknis-$from.pdf" : "verifikasi-teknis-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    /**
     * Rekap Proses Verifikasi Teknis (Perizinan): dipisah per hari + total seluruh rentang.
     */
    protected function rekapVerifikasiPayload(Request $request): array
    {
        $user = $request->user();
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;
        $cols = $request->input('cols', []);

        $items = ReportItem::query()
            ->whereHas('category', fn($q) => $q->where('is_perizinan', true))
            ->whereHas('report', fn($q) => $q->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with([
                'report:id,report_date',
                'category:id,name,is_perizinan',
                'jenisLayanan:id,name,parent_id',
                'jenisLayanan.parent:id,name',
            ])
            ->get();

        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $fmt = fn(Carbon $d) => sprintf('%s, %d %s %d', $hari[$d->format('l')] ?? '', $d->day, $bulan[$d->month] ?? '', $d->year);
        $short = fn(Carbon $d) => sprintf('%d %s %d', $d->day, $bulan[$d->month] ?? '', $d->year);

        $itemsByDate = $items->groupBy(fn($i) => $i->report?->report_date instanceof Carbon
            ? $i->report->report_date->toDateString()
            : substr((string) $i->report?->report_date, 0, 10));

        // Satu tabel funnel per hari (hanya hari yang ada datanya).
        $days = collect();
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $dayItems = $itemsByDate->get($cursor->toDateString(), collect());
            if ($dayItems->isNotEmpty()) {
                $days->push([
                    'label' => $fmt($cursor->copy()),
                    'rows' => $this->funnelByLayanan($dayItems),
                ]);
            }
            $cursor->addDay();
        }

        $totalLabel = $from->equalTo($to)
            ? ('Total ' . $short($from))
            : ('Total ' . $short($from) . ' - ' . $short($to));

        return [
            'from' => $from,
            'to' => $to,
            'period_label' => $from->equalTo($to) ? $fmt($from) : ($fmt($from) . ' s.d. ' . $fmt($to)),
            'total_label' => $totalLabel,
            'days' => $days,
            'total_rows' => $this->funnelByLayanan($items),
            'cols' => $cols,
        ];
    }

    public function rekapKehadiranData(Request $request)
    {
        return response()->json($this->kehadiranPayload($request));
    }

    public function rekapKehadiranPreview(Request $request): Response
    {
        $data = $this->kehadiranPayload($request);
        return response()->view('pdf.rekap_kehadiran', $data);
    }

    public function rekapKehadiranDownload(Request $request): Response
    {
        $data = $this->kehadiranPayload($request);
        $pdf = Pdf::loadView('pdf.rekap_kehadiran', $data)
            ->setPaper('a4', 'landscape')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "kehadiran-pemohon-$from.pdf" : "kehadiran-pemohon-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    /**
     * Jenis layanan "Pengunjung MPP" yang angkanya ditarik langsung dari data
     * loket sub bidang terkait (bukan dari input manual kategori kehadiran).
     * exclude = nama loket yang TIDAK dihitung sebagai pengunjung (kanal jarak jauh).
     *
     * @var array<int,array{jl:string,sub_like:string,exclude:array<int,string>}>
     */
    private const KEHADIRAN_LOKET_SOURCES = [
        ['jl' => 'KLINIK INVESTASI', 'sub_like' => '%Klinik Investasi%', 'exclude' => []],
        ['jl' => 'PTSP SURABAYA PUSAT', 'sub_like' => 'SPP Pusat', 'exclude' => ['Telepon Masuk', 'Telepon Keluar', 'Hub Pemohon via WA']],
    ];

    /**
     * Bangun satu grup baris kehadiran (induk + anak per loket) dari data loket
     * sebuah sub bidang. Bentuk kembalian sama dengan grup di kehadiranPayload.
     * Hanya item ber-loket aktif (selain yang dikecualikan) yang dihitung; item
     * tanpa loket otomatis tidak ikut.
     *
     * @param  array{jl:string,sub_like:string,exclude:array<int,string>}  $src
     * @return array{name:string,sort:int,days:array<string,int>,total:int,children:array}|null
     */
    protected function kehadiranLoketGroup(array $src, int $sort, Carbon $from, Carbon $to): ?array
    {
        $sub = SubBidang::with(['lokets' => fn($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
            ->where('name', 'like', $src['sub_like'])
            ->first();
        if (! $sub) {
            return null;
        }

        $exclude = collect($src['exclude'])->map(fn($n) => mb_strtolower(trim($n)))->all();
        $lokets = $sub->lokets->reject(fn($l) => in_array(mb_strtolower(trim($l->name)), $exclude, true))->values();
        $sortOf = $lokets->mapWithKeys(fn($l) => [$l->id => $l->sort_order ?? 9999]);

        $items = ReportItem::query()
            ->where('sub_bidang_id', $sub->id)
            ->whereIn('loket_id', $lokets->pluck('id'))
            ->whereHas('report', fn($q) => $q->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with(['report:id,report_date', 'loket:id,name'])
            ->get();

        $dateOf = fn($i) => $i->report?->report_date instanceof Carbon
            ? $i->report->report_date->toDateString()
            : substr((string) $i->report?->report_date, 0, 10);

        $days = [];
        $total = 0;
        $children = [];
        foreach ($items as $it) {
            $dk = $dateOf($it);
            if (! $dk) {
                continue;
            }
            $qty = (int) $it->jumlah;
            $days[$dk] = ($days[$dk] ?? 0) + $qty;
            $total += $qty;

            $lid = $it->loket_id;
            if ($lid) {
                if (! isset($children[$lid])) {
                    $children[$lid] = ['name' => $it->loket?->name ?? '—', 'sort' => $sortOf[$lid] ?? 9999, 'days' => [], 'total' => 0];
                }
                $children[$lid]['days'][$dk] = ($children[$lid]['days'][$dk] ?? 0) + $qty;
                $children[$lid]['total'] += $qty;
            }
        }

        return ['name' => $src['jl'], 'sort' => $sort, 'days' => $days, 'total' => $total, 'children' => $children];
    }

    /**
     * Rekapan Harian Kehadiran Pemohon MPP: pivot baris = jenis layanan (induk +
     * rincian anak), kolom = tanggal yang ada datanya, nilai = SUM(jumlah).
     * Baris KLINIK INVESTASI & PTSP SURABAYA PUSAT ditarik dari loket sub bidang
     * terkait (lihat KEHADIRAN_LOKET_SOURCES), bukan dari input manual kategori ini.
     */
    protected function kehadiranPayload(Request $request): array
    {
        $user = $request->user();
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        // Jenis layanan yang sumbernya dipindah ke data loket sub bidang: item
        // manualnya di kategori kehadiran diabaikan agar tidak dobel dengan loket.
        $catKehId = \App\Models\Category::where('slug', 'kehadiran-pemohon-mpp')->value('id');
        $srcNames = array_column(self::KEHADIRAN_LOKET_SOURCES, 'jl');
        $srcParents = \App\Models\JenisLayanan::where('category_id', $catKehId)
            ->whereNull('parent_id')
            ->whereIn('name', $srcNames)
            ->get(['id', 'name', 'sort_order']);
        $excludeJlIds = \App\Models\JenisLayanan::whereIn('id', $srcParents->pluck('id'))
            ->orWhereIn('parent_id', $srcParents->pluck('id'))
            ->pluck('id')->all();

        $items = ReportItem::query()
            ->whereHas('category', fn($q) => $q->where('slug', 'kehadiran-pemohon-mpp'))
            ->when($excludeJlIds, fn($q) => $q->whereNotIn('jenis_layanan_id', $excludeJlIds))
            ->whereHas('report', fn($q) => $q->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with([
                'report:id,report_date',
                'jenisLayanan:id,name,parent_id,sort_order',
                'jenisLayanan.parent:id,name,sort_order',
            ])
            ->get();

        $dateOf = fn($i) => $i->report?->report_date instanceof Carbon
            ? $i->report->report_date->toDateString()
            : substr((string) $i->report?->report_date, 0, 10);

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $hariShort = [
            'Sunday' => 'Min',
            'Monday' => 'Sen',
            'Tuesday' => 'Sel',
            'Wednesday' => 'Rab',
            'Thursday' => 'Kam',
            'Friday' => 'Jum',
            'Saturday' => 'Sab',
        ];

        // Kelompokkan induk → anak.
        $groups = [];
        foreach ($items as $it) {
            $jl = $it->jenisLayanan;
            $pid = $jl?->parent_id ?: ($jl?->id ?: 0);
            $pname = $jl?->parent?->name ?: ($jl?->name ?: '— Tanpa Layanan —');
            $psort = $jl?->parent?->sort_order ?? $jl?->sort_order ?? 9999;
            $dateKey = $dateOf($it);
            $qty = (int) $it->jumlah;

            if (! isset($groups[$pid])) {
                $groups[$pid] = ['name' => $pname, 'sort' => $psort, 'days' => [], 'total' => 0, 'children' => []];
            }
            $groups[$pid]['days'][$dateKey] = ($groups[$pid]['days'][$dateKey] ?? 0) + $qty;
            $groups[$pid]['total'] += $qty;

            // Baris anak hanya untuk item yang memang punya induk.
            if ($jl && $jl->parent_id) {
                $cid = $jl->id;
                if (! isset($groups[$pid]['children'][$cid])) {
                    $groups[$pid]['children'][$cid] = ['name' => $jl->name, 'sort' => $jl->sort_order ?? 9999, 'days' => [], 'total' => 0];
                }
                $groups[$pid]['children'][$cid]['days'][$dateKey] = ($groups[$pid]['children'][$cid]['days'][$dateKey] ?? 0) + $qty;
                $groups[$pid]['children'][$cid]['total'] += $qty;
            }
        }

        // Sisipkan baris yang ditarik dari loket sub bidang (Klinik Investasi & PTSP Pusat).
        foreach (self::KEHADIRAN_LOKET_SOURCES as $src) {
            $parent = $srcParents->firstWhere('name', $src['jl']);
            $group = $this->kehadiranLoketGroup($src, (int) ($parent?->sort_order ?? 9999), $from, $to);
            if ($group) {
                $groups['loket-' . $src['jl']] = $group;
            }
        }

        // Induk yang punya anak: totalnya = JUMLAH ANAK. Angka yang diinput langsung
        // pada induk adalah total/rekap dari anak-anaknya, jadi tidak dihitung lagi
        // (kalau dijumlah dengan anak akan dobel). Induk tanpa anak tetap pakai
        // angkanya sendiri. Untuk grup loket ini idempoten (induk sudah = Σ anak).
        foreach ($groups as &$g) {
            if (! empty($g['children'])) {
                $sumDays = [];
                $sumTotal = 0;
                foreach ($g['children'] as $c) {
                    foreach ($c['days'] as $dk => $v) {
                        $sumDays[$dk] = ($sumDays[$dk] ?? 0) + $v;
                    }
                    $sumTotal += $c['total'];
                }
                $g['days'] = $sumDays;
                $g['total'] = $sumTotal;
            }
        }
        unset($g);

        // Kolom tanggal = union hari yang ada datanya (kehadiran + loket), urut menaik.
        $dateKeys = collect($groups)->flatMap(fn($g) => array_keys($g['days']))
            ->filter()->unique()->sort()->values();
        $days = $dateKeys->map(function ($ds) use ($hariShort) {
            $d = Carbon::parse($ds);
            return ['date' => $ds, 'label' => (string) $d->day, 'dow' => $hariShort[$d->format('l')] ?? ''];
        })->values();

        uasort($groups, fn($a, $b) => [$a['sort'], $a['name']] <=> [$b['sort'], $b['name']]);

        $cellsFor = fn(array $dayMap) => $days->map(fn($d) => (int) ($dayMap[$d['date']] ?? 0))->values()->all();

        $rows = [];
        $no = 0;
        $colTotals = array_fill(0, $days->count(), 0);
        $grand = 0;
        foreach ($groups as $g) {
            $no++;
            $cells = $cellsFor($g['days']);
            foreach ($cells as $idx => $v) {
                $colTotals[$idx] += $v;
            }
            $grand += $g['total'];

            $children = collect($g['children'])
                ->sortBy(fn($c) => sprintf('%05d-%s', $c['sort'], $c['name']))
                ->map(fn($c) => [
                    'name' => $c['name'],
                    'cells' => $cellsFor($c['days']),
                    'total' => (int) $c['total'],
                ])->values()->all();

            $rows[] = [
                'no' => $no,
                'name' => $g['name'],
                'cells' => $cells,
                'total' => (int) $g['total'],
                'children' => $children,
            ];
        }

        // Label periode (mengikuti gaya "BULAN JUNI MINGGU KE-2 2026").
        $sameMonth = $from->month === $to->month && $from->year === $to->year;
        $weekOfMonth = (int) ceil($from->day / 7);
        $bulanFrom = $bulan[$from->month] ?? $from->format('F');
        $bulanTo = $bulan[$to->month] ?? $to->format('F');
        if ($from->equalTo($to)) {
            $periodLabel = sprintf('%d %s %d', $from->day, $bulanFrom, $from->year);
        } elseif ($sameMonth && $from->diffInDays($to) <= 6) {
            $periodLabel = sprintf('BULAN %s MINGGU KE-%d %d', strtoupper($bulanFrom), $weekOfMonth, $from->year);
        } else {
            $periodLabel = sprintf('%d %s %d s.d. %d %s %d', $from->day, $bulanFrom, $from->year, $to->day, $bulanTo, $to->year);
        }
        $rangeLabel = $from->equalTo($to)
            ? sprintf('%d %s %d', $from->day, $bulanFrom, $from->year)
            : sprintf('%d %s %d – %d %s %d', $from->day, $bulanFrom, $from->year, $to->day, $bulanTo, $to->year);

        return [
            'from' => $from,
            'to' => $to,
            'period_label' => $periodLabel,
            'range_label' => $rangeLabel,
            'days' => $days->all(),
            'rows' => $rows,
            'col_totals' => array_values($colTotals),
            'grand_total' => (int) $grand,
        ];
    }

    public function rekapPengunjungSppData(Request $request)
    {
        return response()->json($this->pengunjungSppPayload($request));
    }

    public function rekapPengunjungSppPreview(Request $request): Response
    {
        $data = $this->pengunjungSppPayload($request);
        return response()->view('pdf.rekap_pengunjung_spp', $data);
    }

    public function rekapPengunjungSppDownload(Request $request): Response
    {
        $data = $this->pengunjungSppPayload($request);
        $pdf = Pdf::loadView('pdf.rekap_pengunjung_spp', $data)
            ->setPaper('a4', 'landscape')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "pengunjung-spp-$from.pdf" : "pengunjung-spp-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    /**
     * Rekap Pengunjung SPP: satu tabel per lokasi SPP, baris = loket, kolom = setiap
     * tanggal pada rentang (termasuk hari nol), nilai = SUM(jumlah). Hanya entri yang
     * berada di loket (loket_id terisi). Tanpa filter kategori.
     */
    protected function pengunjungSppPayload(Request $request): array
    {
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $sppSubs = SubBidang::with([
            'lokets' => fn($q) => $q
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name'),
        ])
            ->where('is_active', true)
            ->where('name', 'like', 'SPP%')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'sort_order']);

        // Opsi kecualikan sub bidang tertentu (mis. "SPP Pusat" di Rekap Semua,
        // karena sudah tercakup di Pengunjung MPP) — hindari dobel.
        $excludeSub = collect((array) $request->input('exclude_sub', []))
            ->map(fn ($n) => mb_strtolower(trim($n)))->filter()->all();
        if ($excludeSub) {
            $sppSubs = $sppSubs->reject(fn ($s) => in_array(mb_strtolower(trim($s->name)), $excludeSub, true))->values();
        }

        $sppIds = $sppSubs->pluck('id');

        $items = ReportItem::query()
            ->whereIn('sub_bidang_id', $sppIds)
            ->whereNotNull('loket_id')
            ->whereHas('report', function ($q) use ($from, $to) {
                $q->whereBetween('report_date', [
                    $from->toDateString(),
                    $to->toDateString(),
                ]);
            })
            ->with([
                'report:id,report_date',
                'loket:id,name',
                'photos',
                'category:id,is_service',
            ])
            ->get();

        $dateOf = fn($i) => $i->report?->report_date instanceof Carbon
            ? $i->report->report_date->toDateString()
            : substr((string) $i->report?->report_date, 0, 10);

        $days = collect();
        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $days->push([
                'date' => $cursor->toDateString(),
                'label' => sprintf(
                    '%d %s %d',
                    $cursor->day,
                    $bulan[$cursor->month] ?? $cursor->format('F'),
                    $cursor->year
                ),
            ]);

            $cursor->addDay();
        }

        $cellsFor = fn(array $dayMap) => $days
            ->map(fn($d) => (int) ($dayMap[$d['date']] ?? 0))
            ->values()
            ->all();

        $dayMapFor = function ($group) use ($dateOf) {
            $map = [];

            foreach ($group as $item) {
                $date = $dateOf($item);

                $map[$date] = ($map[$date] ?? 0) + (int) $item->jumlah;
            }

            return $map;
        };

        $itemsBySub = $items->groupBy('sub_bidang_id');
        $collageOn = $request->boolean('collage', true);

        $locations = [];

        foreach ($sppSubs as $sub) {
            $subItems = $itemsBySub->get($sub->id, collect());

            if ($subItems->isEmpty()) {
                continue;
            }

            $byLoket = $subItems->groupBy('loket_id');
            $masterLokets = $sub->lokets;

            $rows = collect();
            $seen = [];
            $no = 0;

            foreach ($masterLokets as $loket) {
                $no++;

                $group = $byLoket->get($loket->id, collect());

                $rows->push([
                    'no' => $no,
                    'name' => $loket->name,
                    'cells' => $cellsFor($dayMapFor($group)),
                    'total' => (int) $group->sum('jumlah'),
                ]);

                $seen[$loket->id] = true;
            }

            foreach ($byLoket as $loketId => $group) {
                if ($loketId && !isset($seen[$loketId])) {
                    $no++;

                    $rows->push([
                        'no' => $no,
                        'name' => $group->first()->loket?->name ?? 'Loket',
                        'cells' => $cellsFor($dayMapFor($group)),
                        'total' => (int) $group->sum('jumlah'),
                    ]);
                }
            }

            $colTotals = array_fill(0, $days->count(), 0);

            foreach ($rows as $row) {
                foreach ($row['cells'] as $idx => $value) {
                    $colTotals[$idx] += $value;
                }
            }

            $locations[] = [
                'name' => $sub->name,
                'rows' => $rows->values()->all(),
                'col_totals' => array_values($colTotals),
                'total' => (int) $subItems->sum('jumlah'),
                'collage_img' => $collageOn ? $this->collageImage($subItems, false) : null,
            ];
        }

        $sameMonth = $from->month === $to->month
            && $from->year === $to->year;

        $weekOfMonth = (int) ceil($from->day / 7);

        $bulanFrom = $bulan[$from->month] ?? $from->format('F');
        $bulanTo = $bulan[$to->month] ?? $to->format('F');

        if ($from->equalTo($to)) {
            $periodLabel = sprintf(
                '%d %s %d',
                $from->day,
                $bulanFrom,
                $from->year
            );
        } elseif ($sameMonth && $from->diffInDays($to) <= 6) {
            $periodLabel = sprintf(
                'BULAN %s MINGGU KE-%d %d',
                strtoupper($bulanFrom),
                $weekOfMonth,
                $from->year
            );
        } else {
            $periodLabel = sprintf(
                '%d %s %d s.d. %d %s %d',
                $from->day,
                $bulanFrom,
                $from->year,
                $to->day,
                $bulanTo,
                $to->year
            );
        }

        $rangeLabel = $from->equalTo($to)
            ? sprintf(
                '%d %s %d',
                $from->day,
                $bulanFrom,
                $from->year
            )
            : sprintf(
                '%d %s %d – %d %s %d',
                $from->day,
                $bulanFrom,
                $from->year,
                $to->day,
                $bulanTo,
                $to->year
            );

        return [
            'from' => $from,
            'to' => $to,
            'period_label' => $periodLabel,
            'range_label' => $rangeLabel,
            'days' => $days->all(),
            'locations' => $locations,
        ];
    }

    public function rekapPengunjungOnlineData(Request $request)
    {
        return response()->json($this->pengunjungOnlinePayload($request));
    }

    public function rekapPengunjungOnlinePreview(Request $request): Response
    {
        $data = $this->pengunjungOnlinePayload($request);
        return response()->view('pdf.rekap_pengunjung_online', $data);
    }

    public function rekapPengunjungOnlineDownload(Request $request): Response
    {
        $data = $this->pengunjungOnlinePayload($request);
        $pdf = Pdf::loadView('pdf.rekap_pengunjung_online', $data)
            ->setPaper('a4', 'landscape')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "pengunjung-online-$from.pdf" : "pengunjung-online-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    /**
     * Rekap Pengunjung Online MPP: satu tabel, baris = jenis layanan online
     * (TAKON SOBAT, WARGAKU, SIPINTAR, PTSP PUSAT, PTSP TIMUR), kolom = setiap
     * tanggal pada rentang (dengan nama hari), nilai = SUM(jumlah).
     */
    protected function pengunjungOnlinePayload(Request $request): array
    {
        $user = $request->user();
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        $catId = \App\Models\Category::where('slug', 'pengunjung-online-mpp')->value('id');

        // Master jenis layanan online (induk) — selalu ditampilkan walau 0.
        $master = JenisLayanan::where('is_active', true)
            ->where('category_id', $catId)
            ->whereNull('parent_id')
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'sort_order']);

        $items = ReportItem::query()
            ->where('category_id', $catId)
            ->whereHas('report', fn($q) => $q->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with(['report:id,report_date', 'jenisLayanan:id,name,parent_id'])
            ->get();

        $dateOf = fn($i) => $i->report?->report_date instanceof Carbon
            ? $i->report->report_date->toDateString()
            : substr((string) $i->report?->report_date, 0, 10);

        // Kolom = seluruh hari pada rentang.
        $days = collect();
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $days->push([
                'date' => $cursor->toDateString(),
                'dow' => $hari[$cursor->format('l')] ?? '',
                'label' => sprintf('%d %s %d', $cursor->day, $bulan[$cursor->month] ?? $cursor->format('F'), $cursor->year),
            ]);
            $cursor->addDay();
        }

        $cellsFor = fn(array $dayMap) => $days->map(fn($d) => (int) ($dayMap[$d['date']] ?? 0))->values()->all();

        // Agregasi per jenis layanan (anak di-roll-up ke induk).
        $byJl = [];
        $extraNames = [];
        foreach ($items as $it) {
            $jl = $it->jenisLayanan;
            $pid = $jl?->parent_id ?: ($jl?->id ?: 0);
            $extraNames[$pid] = $jl?->parent?->name ?? $jl?->name ?? '— Tanpa Layanan —';
            $dk = $dateOf($it);
            $byJl[$pid][$dk] = ($byJl[$pid][$dk] ?? 0) + (int) $it->jumlah;
        }

        $rows = collect();
        $seen = [];
        $no = 0;
        foreach ($master as $m) {
            $no++;
            $map = $byJl[$m->id] ?? [];
            $cells = $cellsFor($map);
            $rows->push(['no' => $no, 'name' => $m->name, 'cells' => $cells, 'total' => array_sum($cells)]);
            $seen[$m->id] = true;
        }
        // Layanan online di luar master (bila ada datanya).
        foreach ($byJl as $pid => $map) {
            if (! isset($seen[$pid]) && $pid) {
                $no++;
                $cells = $cellsFor($map);
                $rows->push(['no' => $no, 'name' => $extraNames[$pid] ?? 'Layanan', 'cells' => $cells, 'total' => array_sum($cells)]);
            }
        }

        $colTotals = array_fill(0, $days->count(), 0);
        foreach ($rows as $r) {
            foreach ($r['cells'] as $idx => $v) {
                $colTotals[$idx] += $v;
            }
        }
        $grand = array_sum($colTotals);

        $sameMonth = $from->month === $to->month && $from->year === $to->year;
        $weekOfMonth = (int) ceil($from->day / 7);
        $bulanFrom = $bulan[$from->month] ?? $from->format('F');
        $bulanTo = $bulan[$to->month] ?? $to->format('F');
        if ($from->equalTo($to)) {
            $periodLabel = sprintf('%d %s %d', $from->day, $bulanFrom, $from->year);
        } elseif ($sameMonth && $from->diffInDays($to) <= 6) {
            $periodLabel = sprintf('BULAN %s MINGGU KE-%d %d', strtoupper($bulanFrom), $weekOfMonth, $from->year);
        } else {
            $periodLabel = sprintf('%d %s %d s.d. %d %s %d', $from->day, $bulanFrom, $from->year, $to->day, $bulanTo, $to->year);
        }
        $rangeLabel = $from->equalTo($to)
            ? sprintf('%d %s %d', $from->day, $bulanFrom, $from->year)
            : sprintf('%d %s %d – %d %s %d', $from->day, $bulanFrom, $from->year, $to->day, $bulanTo, $to->year);

        return [
            'from' => $from,
            'to' => $to,
            'period_label' => $periodLabel,
            'range_label' => $rangeLabel,
            'days' => $days->all(),
            'rows' => $rows->values()->all(),
            'col_totals' => array_values($colTotals),
            'grand_total' => (int) $grand,
        ];
    }

    public function rekapKlinikInvestasiData(Request $request)
    {
        return response()->json($this->klinikInvestasiPayload($request));
    }

    public function rekapKlinikInvestasiPreview(Request $request): Response
    {
        $data = $this->klinikInvestasiPayload($request);
        return response()->view('pdf.rekap_pengunjung_klinik', $data);
    }

    public function rekapKlinikInvestasiDownload(Request $request): Response
    {
        $data = $this->klinikInvestasiPayload($request);
        $pdf = Pdf::loadView('pdf.rekap_pengunjung_klinik', $data)
            ->setPaper('a4', 'landscape')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "pengunjung-klinik-investasi-$from.pdf" : "pengunjung-klinik-investasi-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    /**
     * Rekap Pengunjung Klinik Investasi: satu tabel, baris = loket (Konsultasi
     * Perizinan, Konsultasi LKPM, dst.), kolom = setiap tanggal pada rentang
     * (dengan nama hari), nilai = SUM(jumlah). Item tanpa loket masuk baris tersendiri.
     */
    protected function klinikInvestasiPayload(Request $request): array
    {
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        $sub = SubBidang::where('name', 'like', '%Klinik Investasi%')
            ->first();

        if (!$sub) {
            return [
                'from' => $from,
                'to' => $to,
                'period_label' => '',
                'range_label' => '',
                'days' => [],
                'rows' => [],
                'col_totals' => [],
                'grand_total' => 0,
            ];
        }

        $subId = $sub->id;

        $lokets = $sub->lokets()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'lokets.id',
                'lokets.name',
                'lokets.sort_order',
            ]);

        $items = ReportItem::query()
            ->where('sub_bidang_id', $subId)
            ->whereHas('report', function ($q) use ($from, $to) {
                $q->whereBetween('report_date', [
                    $from->toDateString(),
                    $to->toDateString(),
                ]);
            })
            ->with([
                'report:id,report_date',
                'loket:id,name',
                'photos',
                'category:id,is_service',
            ])
            ->get();

        $dateOf = fn($i) => $i->report?->report_date instanceof Carbon
            ? $i->report->report_date->toDateString()
            : substr((string) $i->report?->report_date, 0, 10);

        $days = collect();
        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $days->push([
                'date' => $cursor->toDateString(),
                'dow' => $hari[$cursor->format('l')] ?? '',
                'label' => sprintf(
                    '%d %s %d',
                    $cursor->day,
                    $bulan[$cursor->month] ?? $cursor->format('F'),
                    $cursor->year
                ),
            ]);

            $cursor->addDay();
        }

        $cellsFor = fn(array $dayMap) => $days
            ->map(fn($d) => (int) ($dayMap[$d['date']] ?? 0))
            ->values()
            ->all();

        $dayMapFor = function ($group) use ($dateOf) {
            $map = [];

            foreach ($group as $item) {
                $date = $dateOf($item);

                $map[$date] = ($map[$date] ?? 0)
                    + (int) $item->jumlah;
            }

            return $map;
        };

        $byLoket = $items->groupBy('loket_id');

        $rows = collect();
        $seen = [];
        $no = 0;

        foreach ($lokets as $loket) {
            $no++;

            $group = $byLoket->get($loket->id, collect());

            $cells = $cellsFor($dayMapFor($group));

            $rows->push([
                'no' => $no,
                'name' => $loket->name,
                'cells' => $cells,
                'total' => array_sum($cells),
            ]);

            $seen[$loket->id] = true;
        }

        foreach ($byLoket as $loketId => $group) {
            if ($loketId && !isset($seen[$loketId])) {
                $no++;

                $cells = $cellsFor($dayMapFor($group));

                $rows->push([
                    'no' => $no,
                    'name' => $group->first()->loket?->name ?? 'Loket',
                    'cells' => $cells,
                    'total' => array_sum($cells),
                ]);
            }
        }

        $noLoket = $items->whereNull('loket_id');

        if ($noLoket->isNotEmpty()) {
            $no++;

            $cells = $cellsFor($dayMapFor($noLoket));

            $rows->push([
                'no' => $no,
                'name' => '(Tanpa Loket)',
                'cells' => $cells,
                'total' => array_sum($cells),
            ]);
        }

        $colTotals = array_fill(0, $days->count(), 0);

        foreach ($rows as $row) {
            foreach ($row['cells'] as $idx => $value) {
                $colTotals[$idx] += $value;
            }
        }

        $grand = array_sum($colTotals);

        $sameMonth = $from->month === $to->month
            && $from->year === $to->year;

        $weekOfMonth = (int) ceil($from->day / 7);

        $bulanFrom = $bulan[$from->month] ?? $from->format('F');
        $bulanTo = $bulan[$to->month] ?? $to->format('F');

        if ($from->equalTo($to)) {
            $periodLabel = sprintf(
                '%d %s %d',
                $from->day,
                $bulanFrom,
                $from->year
            );
        } elseif ($sameMonth && $from->diffInDays($to) <= 6) {
            $periodLabel = sprintf(
                'BULAN %s MINGGU KE-%d %d',
                strtoupper($bulanFrom),
                $weekOfMonth,
                $from->year
            );
        } else {
            $periodLabel = sprintf(
                '%d %s %d s.d. %d %s %d',
                $from->day,
                $bulanFrom,
                $from->year,
                $to->day,
                $bulanTo,
                $to->year
            );
        }

        $rangeLabel = $from->equalTo($to)
            ? sprintf(
                '%d %s %d',
                $from->day,
                $bulanFrom,
                $from->year
            )
            : sprintf(
                '%d %s %d – %d %s %d',
                $from->day,
                $bulanFrom,
                $from->year,
                $to->day,
                $bulanTo,
                $to->year
            );

        return [
            'from' => $from,
            'to' => $to,
            'period_label' => $periodLabel,
            'range_label' => $rangeLabel,
            'days' => $days->all(),
            'rows' => $rows->values()->all(),
            'col_totals' => array_values($colTotals),
            'grand_total' => (int) $grand,
            'collage_img' => $request->boolean('collage', true) ? $this->collageImage($items, false) : null,
        ];
    }

    public function rekapPenanamanModalData(Request $request)
    {
        $user = $request->user();
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $bidangId = Bidang::where('name', 'like', '%Penanaman Modal%')->value('id');
        $subId = SubBidang::where('name', 'like', '%Penanaman Modal%')
            ->when($bidangId, fn($q) => $q->where('bidang_id', $bidangId))
            ->value('id');
        $catIds = \App\Models\Category::whereIn('slug', ['pelayanan', 'pengawasan'])->pluck('id');

        $q = ReportItem::query()
            ->where('sub_bidang_id', $subId)
            ->whereIn('category_id', $catIds)
            ->whereHas('report', fn($w) => $w->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with([
                'category:id,name,color,is_service',
                'subBidang:id,name',
                'loket:id,name',
                'jenisLayanan:id,name',
                'photos',
                'report:id,report_date,title',
            ])
            ->orderByDesc(Report::select('report_date')->whereColumn('reports.id', 'report_items.report_id'))
            ->orderByDesc('report_items.id');

        $perPage = max(1, min((int) $request->integer('per_page', 200), 500));

        return response()->json($q->paginate($perPage));
    }

    public function rekapPenanamanModalPreview(Request $request): Response
    {
        return response()->view('pdf.rekap_penanaman_modal_list', $this->penanamanModalListPayload($request));
    }

    public function rekapPenanamanModalDownload(Request $request): Response
    {
        $data = $this->penanamanModalListPayload($request);
        $pdf = Pdf::loadView('pdf.rekap_penanaman_modal_list', $data)
            ->setPaper('a4', 'landscape')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "penanaman-modal-$from.pdf" : "penanaman-modal-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }

    protected function penanamanModalListPayload(Request $request): array
    {
        $user = $request->user();
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $bidangId = Bidang::where('name', 'like', '%Penanaman Modal%')->value('id');
        $subId = SubBidang::where('name', 'like', '%Penanaman Modal%')
            ->when($bidangId, fn($q) => $q->where('bidang_id', $bidangId))
            ->value('id');
        $catIds = \App\Models\Category::whereIn('slug', ['pelayanan', 'pengawasan'])->pluck('id');

        $items = ReportItem::query()
            ->where('sub_bidang_id', $subId)
            ->whereIn('category_id', $catIds)
            ->whereHas('report', fn($w) => $w->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with([
                'category:id,name',
                'loket:id,name',
                'jenisLayanan:id,name',
                'photos',
                'report:id,report_date',
            ])
            ->orderBy(Report::select('report_date')->whereColumn('reports.id', 'report_items.report_id'))
            ->orderBy('report_items.id')
            ->get();

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $bulanFrom = $bulan[$from->month] ?? $from->format('F');
        $bulanTo = $bulan[$to->month] ?? $to->format('F');
        $rangeLabel = $from->equalTo($to)
            ? sprintf('%d %s %d', $from->day, $bulanFrom, $from->year)
            : sprintf('%d %s %d – %d %s %d', $from->day, $bulanFrom, $from->year, $to->day, $bulanTo, $to->year);

        return [
            'from' => $from,
            'to' => $to,
            'range_label' => $rangeLabel,
            'items' => $items,
        ];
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
            ->when(! $admin, fn($q) => $q->where('id', $user?->bidang_id))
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
            ->whereBetween('report_date', [$from->toDateString(), $to->toDateString()])
            ->get();
        $itemsByBidang = $reports->groupBy('bidang_id')->map(fn($rs) => $rs->flatMap->items);

        // Pemetaan item ke jenis layanan induk (roll-up anak → induk).
        $parentId = fn($i) => $i->jenisLayanan?->parent_id ?: $i->jenis_layanan_id;

        $units = $bidangs->map(function ($bidang) use ($subsByBidang, $loketsBySub, $jlByBidang, $itemsByBidang, $parentId) {
            $unitItems = $itemsByBidang->get($bidang->id, collect());
            // Hanya laporkan unit yang ada laporannya pada periode ini.
            if ($unitItems->isEmpty()) {
                return null;
            }
            $loketItems = $unitItems->filter(fn($i) => $i->loket_id);
            $nonLoket = $unitItems->reject(fn($i) => $i->loket_id);

            // Sub unit: hanya yang ada datanya; tetap menampilkan SEMUA loket aktifnya (incl 0).
            $subWithData = $loketItems->pluck('sub_bidang_id')->filter()->unique()->all();
            $subs = ($subsByBidang->get($bidang->id, collect()))
                ->filter(fn($sub) => in_array($sub->id, $subWithData))
                ->map(function ($sub) use ($loketsBySub, $loketItems) {
                    $subItems = $loketItems->where('sub_bidang_id', $sub->id);
                    $cnt = $subItems->groupBy('loket_id')->map(fn($g) => (int) $g->sum('jumlah'));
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
            $perizSource = $nonLoket->filter(fn($i) => $i->category?->is_perizinan);
            $perizItems = $perizSource->groupBy($parentId);
            $perizinan = $perizSource->isEmpty() ? collect() : $jlMaster->filter(fn($j) => $j->category?->is_perizinan)->map(function ($j) use ($perizItems) {
                $g = $perizItems->get($j->id, collect());

                return [
                    'name' => $j->name,
                    'berkas_masuk' => (int) $g->sum('berkas_masuk'),
                    'perlu_perbaikan' => (int) $g->sum('perlu_perbaikan'),
                    'proses' => (int) $g->sum('proses'),
                    'selesai' => (int) $g->sum('selesai'),
                    'keterangan' => $g->pluck('notes')->map(fn($n) => trim((string) $n))->filter()->unique()->implode('; '),
                ];
            })->values();

            // Rekap Jenis Layanan/Keperluan unit: hanya bila ada datanya; saat tampil, enumerasi "Verifikasi Berkas" (incl 0) + sisanya.
            $nonPeriz = $nonLoket->reject(fn($i) => $i->category?->is_perizinan);
            $jenis = collect();
            if ($nonPeriz->isNotEmpty()) {
                $byParent = $nonPeriz->groupBy($parentId);
                $verifJl = $jlMaster->filter(fn($j) => $j->category && ! $j->category->is_perizinan && $j->category->name === 'Verifikasi Berkas');
                $used = [];
                foreach ($verifJl as $j) {
                    $jenis->push(['name' => $j->name, 'count' => (int) ($byParent->get($j->id, collect())->sum('jumlah'))]);
                    $used[$j->id] = true;
                }
                // Item non-perizinan lain yang ada datanya (mis. kegiatan), dikelompokkan per jenis layanan/keperluan.
                $rest = $nonPeriz->reject(fn($i) => isset($used[$parentId($i)]))
                    ->groupBy(fn($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: ($i->purpose ?: '—'))
                    ->map(fn($g, $name) => ['name' => $name, 'count' => (int) $g->sum('jumlah')])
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
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $fmt = fn(Carbon $d) => sprintf('%s, %d %s %d', $hari[$d->format('l')] ?? '', $d->day, $bulan[$d->month] ?? '', $d->year);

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
        // Admin boleh semua unit; non-admin hanya unit/bidang miliknya sendiri.
        $u = $request->user();
        abort_unless($u?->isAdmin() || (int) $u?->bidang_id === (int) $bidang->id, 403, 'Tidak diizinkan.');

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
        $pemohonItems = $allItems->reject(fn($i) => $i->category?->is_perizinan);

        $byLoket = $pemohonItems->filter(fn($i) => $i->loket)->groupBy(fn($i) => $i->loket->name)->map(fn($g) => $g->sum('jumlah'))->sortDesc();
        $bySubBidang = $pemohonItems->groupBy(fn($i) => $i->subBidang?->name ?: '— Tanpa Sub Bidang —')->map(fn($g) => $g->sum('jumlah'))->sortDesc();
        // Roll-up ke induk jenis layanan bila ada (mis. KTP/KEPENDUDUKAN → DISPENDUKCAPIL).
        $byJenis = $pemohonItems->groupBy(fn($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: ($i->purpose ?: '-'))->map(fn($g) => $g->sum('jumlah'))->sortDesc();
        $byCategory = $reports->groupBy(fn($r) => $r->category?->name ?: '-');

        $totalItems = (int) $pemohonItems->sum('jumlah');
        $totalViolations = $reports->sum('violations_count');
        $byPerizinan = $this->funnelByLayanan($allItems);

        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $fmt = fn(Carbon $d) => sprintf('%s, %d %s %d', $hari[$d->format('l')] ?? '', $d->day, $bulan[$d->month] ?? '', $d->year);

        return [
            'bidang' => $bidang,
            'from' => $from,
            'to' => $to,
            'with_sub' => $withSub,
            'with_photos' => $request->boolean('with_photos', true),
            'collage' => $request->boolean('collage') ? $this->collagePaths($allItems) : [],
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
        // Admin boleh semua; non-admin hanya sub bidang sendiri atau yang se-bidang.
        $u = $request->user();
        abort_unless(
            $u?->isAdmin()
                || (int) $u?->default_sub_bidang_id === (int) $subBidang->id
                || (int) $u?->bidang_id === (int) $subBidang->bidang_id,
            403,
            'Tidak diizinkan.'
        );

        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        // Sub bidang ada di report_items (bukan reports), jadi di-scope lewat item.
        $items = ReportItem::query()
            ->where('sub_bidang_id', $subBidang->id)
            ->whereHas('report', fn($q) => $q->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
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
            ->sortBy(fn($i) => $i->report?->report_date)
            ->values();

        $pemohonItems = $items->reject(fn($i) => $i->category?->is_perizinan);
        $byLoket = $pemohonItems->filter(fn($i) => $i->loket)->groupBy(fn($i) => $i->loket->name)->map(fn($g) => $g->sum('jumlah'))->sortDesc();
        $byKategori = $pemohonItems->groupBy(fn($i) => $i->category?->name ?: '— Tanpa Kategori —')
            ->map(fn($catItems) => [
                'total' => (int) $catItems->sum('jumlah'),
                'jenis' => $catItems->groupBy(fn($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: ($i->purpose ?: '-'))
                    ->map(fn($g) => (int) $g->sum('jumlah'))
                    ->sortDesc(),
            ])
            ->sortByDesc('total');
        $byPerizinan = $this->funnelByLayanan($items);
        $totalViolations = $items->pluck('report')->filter()->unique('id')->sum('violations_count');

        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $fmt = fn(Carbon $d) => sprintf('%s, %d %s %d', $hari[$d->format('l')] ?? '', $d->day, $bulan[$d->month] ?? '', $d->year);

        return [
            'sub_bidang' => $subBidang->load('bidang:id,name'),
            'from' => $from,
            'to' => $to,
            'with_photos' => $request->boolean('with_photos', true),
            'collage' => $request->boolean('collage') ? $this->collagePaths($items) : [],
            'period_label' => $from->equalTo($to) ? $fmt($from) : ($fmt($from) . ' s.d. ' . $fmt($to)),
            'items' => $items,
            'by_loket' => $byLoket,
            'by_kategori' => $byKategori,
            'by_perizinan' => $byPerizinan,
            'totals' => [
                'items' => (int) $pemohonItems->sum('jumlah'),
                'violations' => $totalViolations,
            ],
        ];
    }

    // ───────────────────────── Unduhan untuk staf (non-admin) ─────────────────────────

    /** Path absolut foto pelayanan (kategori service) acak, maks $max, untuk kolase. */
    protected function collagePaths(\Illuminate\Support\Collection $items, int $max = 16, bool $serviceOnly = true): array
    {
        // Pilih (acak) maksimal $max foto DULU, baru unduh ke lokal — hindari
        // mengunduh ratusan foto dari S3 hanya untuk mengambil 16.
        return $items
            ->filter(fn ($i) => ! $serviceOnly || $i->category?->is_service)
            ->flatMap(fn ($i) => $i->photos ?? collect())
            ->filter(fn ($p) => $p->is_image && $p->path)
            ->unique('id')
            ->shuffle()
            ->take($max)
            ->map(fn ($p) => $p->localPath())
            ->filter(fn ($abs) => $abs && is_file($abs))
            ->values()
            ->all();
    }

    /**
     * Kolase dokumentasi sebagai data-URI PNG (center-crop via GD, jadi TIDAK
     * ke-stretch di DomPDF). Null bila tak ada foto → section foto bisa disembunyikan.
     */
    protected function collageImage(\Illuminate\Support\Collection $items, bool $serviceOnly = true, int $max = 8): ?string
    {
        $paths = $this->collagePaths($items, $max, $serviceOnly);
        if (empty($paths)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($this->buildCollageStrip($paths));
    }

    /**
     * Grid PNG adaptif dari daftar path foto (kolom = min(4, jumlah), baris secukupnya),
     * center-crop tiap sel, tanpa sel kosong. Untuk kolase inline di rekap.
     */
    protected function buildCollageStrip(array $absPaths): string
    {
        $n = count($absPaths);
        $cols = max(1, min(4, $n));
        $rows = (int) ceil($n / $cols);
        $cell = 300;
        $gap = 6;
        $pad = 6;
        $w = $pad * 2 + $cols * $cell + ($cols - 1) * $gap;
        $h = $pad * 2 + $rows * $cell + ($rows - 1) * $gap;

        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        $border = imagecolorallocate($canvas, 203, 213, 225);

        foreach ($absPaths as $idx => $path) {
            $r = intdiv($idx, $cols);
            $c = $idx % $cols;
            $x = $pad + $c * ($cell + $gap);
            $y = $pad + $r * ($cell + $gap);

            $src = @imagecreatefromstring((string) @file_get_contents($path));
            if (! $src) {
                continue;
            }
            $sw = imagesx($src);
            $sh = imagesy($src);
            $side = min($sw, $sh);
            $sx = intdiv($sw - $side, 2);
            $sy = intdiv($sh - $side, 2);
            imagecopyresampled($canvas, $src, $x, $y, $sx, $sy, $cell, $cell, $side, $side);
            imagedestroy($src);
            imagerectangle($canvas, $x, $y, $x + $cell, $y + $cell, $border);
        }

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();
        imagedestroy($canvas);

        return $png;
    }

    /** Susun kolase 4×4 (PNG) dari daftar path foto; center-crop tiap sel. */
    protected function buildCollagePng(array $absPaths): string
    {
        $cols = 4;
        $rows = 4;
        $cell = 320;
        $gap = 8;
        $pad = 12;
        $w = $pad * 2 + $cols * $cell + ($cols - 1) * $gap;
        $h = $pad * 2 + $rows * $cell + ($rows - 1) * $gap;

        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        $empty = imagecolorallocate($canvas, 241, 245, 249);
        $border = imagecolorallocate($canvas, 203, 213, 225);

        for ($idx = 0; $idx < $cols * $rows; $idx++) {
            $r = intdiv($idx, $cols);
            $c = $idx % $cols;
            $x = $pad + $c * ($cell + $gap);
            $y = $pad + $r * ($cell + $gap);

            $src = isset($absPaths[$idx]) ? @imagecreatefromstring((string) @file_get_contents($absPaths[$idx])) : false;
            if ($src) {
                $sw = imagesx($src);
                $sh = imagesy($src);
                $side = min($sw, $sh);
                $sx = intdiv($sw - $side, 2);
                $sy = intdiv($sh - $side, 2);
                imagecopyresampled($canvas, $src, $x, $y, $sx, $sy, $cell, $cell, $side, $side);
                imagedestroy($src);
            } else {
                imagefilledrectangle($canvas, $x, $y, $x + $cell, $y + $cell, $empty);
            }
            imagerectangle($canvas, $x, $y, $x + $cell, $y + $cell, $border);
        }

        if (count($absPaths) === 0) {
            $txt = imagecolorallocate($canvas, 100, 116, 139);
            imagestring($canvas, 5, $pad + 8, intdiv($h, 2) - 8, 'Tidak ada foto pelayanan pada periode ini.', $txt);
        }

        ob_start();
        imagepng($canvas);
        $data = ob_get_clean();
        imagedestroy($canvas);

        return $data;
    }

    /** GET /aktivitas/dokumentasi — kolase PNG 4×4 foto pelayanan acak (lingkup SUB BIDANG user). */
    public function staffDokumentasi(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user, 403);
        abort_unless($user->default_sub_bidang_id, 422, 'Akun Anda belum terhubung ke sub bidang.');

        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $items = ReportItem::query()
            ->whereHas('category', fn ($q) => $q->where('is_service', true))
            ->where('sub_bidang_id', $user->default_sub_bidang_id)
            ->whereHas('report', fn ($q) => $q
                ->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with(['photos', 'category:id,is_service'])
            ->get();

        $png = $this->buildCollagePng($this->collagePaths($items));
        $name = 'dokumentasi-' . $from->format('Ymd') . ($from->ne($to) ? '-sd-' . $to->format('Ymd') : '') . '.png';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /** Payload Rekap Harian versi ringkas: kolase + daftar per loket + total. */
    protected function rekapHarianSimplePayload(Request $request, SubBidang $subBidang): array
    {
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: $from;

        $items = ReportItem::query()
            ->where('sub_bidang_id', $subBidang->id)
            ->whereHas('report', fn ($q) => $q->whereBetween('report_date', [$from->toDateString(), $to->toDateString()]))
            ->with(['loket:id,name', 'jenisLayanan:id,name,parent_id', 'jenisLayanan.parent:id,name', 'category:id,is_perizinan,is_service', 'photos'])
            ->get();

        $pemohon = $items->reject(fn ($i) => $i->category?->is_perizinan);

        // Daftar acuan sesuai sub bidang masing-masing: pakai LOKET bila sub bidang
        // punya loket; jika tidak, pakai daftar JENIS LAYANAN milik sub bidang itu.
        $lokets = $subBidang->lokets()->withPivot('sort_order')->get()
            ->sortBy(fn ($l) => $l->pivot->sort_order ?? 9999)->values();

        $rows = [];
        $extra = collect();

        if ($lokets->isNotEmpty()) {
            $byLoketId = $pemohon->groupBy('loket_id');
            foreach ($lokets as $lk) {
                $g = $byLoketId->get($lk->id, collect());
                $rows[] = [
                    'name' => $lk->name,
                    'total' => (int) $g->sum('jumlah'),
                    'jenis' => collect(),
                ];
            }
            // Entri tanpa loket dikelompokkan per jenis layanan.
            $extra = $byLoketId->get(null, collect())
                ->groupBy(fn ($i) => $i->jenisLayanan?->name ?: ($i->purpose ?: 'Lainnya'))
                ->map(fn ($x) => (int) $x->sum('jumlah'))->filter()->sortDesc();
        } else {
            // Sub bidang tanpa loket → daftar per jenis layanan (di-roll ke induk),
            // hanya yang ada datanya, urut terbanyak.
            $rows = $pemohon
                ->groupBy(fn ($i) => $i->jenisLayanan?->parent?->name ?: $i->jenisLayanan?->name ?: ($i->purpose ?: 'Lainnya'))
                ->map(fn ($g) => (int) $g->sum('jumlah'))->filter()->sortDesc()
                ->map(fn ($total, $name) => ['name' => $name, 'total' => $total, 'jenis' => collect()])
                ->values()->all();
        }

        $bulan = [1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL', 5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS', 9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'];
        $dlabel = fn (Carbon $d) => $d->day . ' ' . ($bulan[$d->month] ?? '') . ' ' . $d->year;
        $tanggal = $from->equalTo($to) ? $dlabel($from) : ($dlabel($from) . ' s.d. ' . $dlabel($to));

        return [
            'sub_bidang' => $subBidang,
            'tanggal' => $tanggal,
            'rows' => $rows,
            'extra' => $extra,
            'total' => (int) $pemohon->sum('jumlah'),
            'collage_img' => $this->collageImage($items, true, 12),
            'from' => $from,
            'to' => $to,
        ];
    }

    /** GET /aktivitas/rekap — rekap PDF lingkup SUB BIDANG user (simple, with_photos, collage). */
    public function staffRekap(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user, 403);
        abort_unless($user->default_sub_bidang_id, 422, 'Akun Anda belum terhubung ke sub bidang.');

        $sub = SubBidang::findOrFail($user->default_sub_bidang_id);

        if ($request->boolean('simple')) {
            $data = $this->rekapHarianSimplePayload($request, $sub);
            $view = 'pdf.rekap_harian';
        } else {
            $data = $this->rekapSubBidangPayload($request, $sub);
            $view = 'pdf.rekap_sub_bidang';
        }

        $pdf = Pdf::loadView($view, $data)
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $slug = Str::slug($sub->name);
        $from = $data['from']?->format('Ymd');
        $to = $data['to']?->format('Ymd');
        $name = $from === $to ? "rekap-$slug-$from.pdf" : "rekap-$slug-$from-sd-$to.pdf";

        return $pdf->stream($name);
    }
}
