<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Category;
use App\Models\JenisLayanan;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SubBidang;
use App\Support\Xlsx;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class AktivitasImportExportController extends Controller
{
    /** Kolom data aktivitas (urutan = urutan kolom pada template & impor). */
    protected array $cols = [
        'tanggal', 'kategori', 'unit_bidang', 'sub_bidang', 'jenis_layanan', 'jumlah', 'waktu',
        'nama_pemohon', 'jenis_kelamin', 'nib', 'perusahaan', 'telepon', 'email', 'keperluan', 'lokasi',
        'berkas_masuk', 'perlu_perbaikan', 'proses', 'selesai', 'jumlah_pelanggaran', 'pertanyaan_aduan', 'solusi', 'catatan',
    ];

    /** Sinonim header → nama kanonik (impor toleran terhadap variasi judul kolom). */
    protected array $synonyms = [
        'date' => 'tanggal', 'tgl' => 'tanggal',
        'category' => 'kategori',
        'unit' => 'unit_bidang', 'bidang' => 'unit_bidang', 'unit_bidang' => 'unit_bidang',
        'subbidang' => 'sub_bidang', 'sub_bidang' => 'sub_bidang',
        'layanan' => 'jenis_layanan', 'jenis_layanan' => 'jenis_layanan',
        'jumlah_pemohon' => 'jumlah', 'qty' => 'jumlah',
        'jam' => 'waktu', 'time' => 'waktu',
        'nama' => 'nama_pemohon', 'pemohon' => 'nama_pemohon',
        'gender' => 'jenis_kelamin', 'jk' => 'jenis_kelamin', 'kelamin' => 'jenis_kelamin',
        'company' => 'perusahaan',
        'telp' => 'telepon', 'phone' => 'telepon', 'no_telp' => 'telepon', 'whatsapp' => 'telepon', 'wa' => 'telepon', 'hp' => 'telepon',
        'tujuan' => 'keperluan', 'purpose' => 'keperluan',
        'location' => 'lokasi', 'lokasi_detail' => 'lokasi',
        'pelanggaran' => 'jumlah_pelanggaran',
        'aduan' => 'pertanyaan_aduan', 'pertanyaan' => 'pertanyaan_aduan', 'complaint' => 'pertanyaan_aduan',
        'solution' => 'solusi',
        'notes' => 'catatan', 'keterangan' => 'catatan',
    ];

    /**
     * Unduh contoh impor .xlsx. Dibuat PER-KATEGORI (param `category_id`): contoh
     * isian + sheet referensi disesuaikan dengan kategori terpilih. Tersedia untuk
     * semua pegawai. Tanpa `category_id` → template lengkap semua kategori.
     */
    public function template(Request $request): Response
    {
        $catId = $request->integer('category_id') ?: null;

        $cat = $catId ? Category::with('bidang:id,name', 'subBidang:id,name')->find($catId) : null;
        $cats = $cat ? collect([$cat]) : Category::with('bidang:id,name', 'subBidang:id,name')->orderBy('name')->get();

        $jlQuery = JenisLayanan::with(['category:id,name', 'bidang:id,name', 'subBidang:id,name', 'parent:id,name'])
            ->orderBy('name');
        if ($cat) {
            $jlQuery->where('category_id', $cat->id);
        }
        $jls = $jlQuery->get();

        $bidangs = Bidang::orderBy('name')->get();
        $subBidangs = SubBidang::with('bidang:id,name')->orderBy('name')->get();

        $sheets = [
            'Aktivitas' => array_merge([$this->cols], $this->exampleRows($cats, $jls)),
            'Petunjuk' => $this->petunjukRows($cat),
            'Kategori' => $this->kategoriRefRows($cats),
            'Jenis Layanan' => array_merge(
                [['ID', 'Nama', 'Kategori', 'Cakupan']],
                $jls->map(fn ($j) => [
                    $j->id,
                    ($j->parent ? $j->parent->name.' › ' : '').$j->name,
                    $j->category?->name,
                    $j->subBidang?->name ?: ($j->bidang?->name ?: 'Global (semua unit)'),
                ])->all()
            ),
        ];
        // Referensi unit hanya relevan saat tidak terikat satu kategori ber-cakupan unit.
        if (! $cat) {
            $sheets['Unit (Bidang)'] = array_merge([['ID', 'Nama']], $bidangs->map(fn ($b) => [$b->id, $b->name])->all());
            $sheets['Sub Bidang'] = array_merge([['ID', 'Nama', 'Unit / Bidang']], $subBidangs->map(fn ($s) => [$s->id, $s->name, $s->bidang?->name])->all());
        }

        $name = $cat ? 'contoh-impor-'.\Illuminate\Support\Str::slug($cat->name) : 'template-impor-aktivitas';

        return $this->xlsxResponse(Xlsx::build($sheets), $name.'.xlsx');
    }

    /** Ekspor aktivitas (filter banyak kategori/unit/sub-bidang + rentang tanggal). */
    public function export(Request $request): Response
    {
        $user = $request->user();

        $catIds = array_filter(array_map('intval', (array) $request->input('category_id', [])));
        $bidIds = array_filter(array_map('intval', (array) $request->input('bidang_id', [])));
        $subIds = array_filter(array_map('intval', (array) $request->input('sub_bidang_id', [])));

        $q = ReportItem::query()
            ->with([
                'category:id,name', 'subBidang:id,name', 'jenisLayanan:id,name',
                'report:id,user_id,bidang_id,report_date,violations_count', 'report.user:id,name', 'report.bidang:id,name',
            ])
            ->orderByDesc(Report::select('report_date')->whereColumn('reports.id', 'report_items.report_id'))
            ->orderByDesc('report_items.id');

        if ($catIds) {
            $q->whereIn('category_id', $catIds);
        }
        if ($subIds) {
            $q->whereIn('sub_bidang_id', $subIds);
        }
        // Visibilitas: admin lihat semua; selain itu ter-scope ke unit/sub-bidang user.
        // Konteks rekap/report dapat melewati pembatasan dengan param `all=1`.
        if (! $request->boolean('all')) {
            $q->visibleTo($user);
        }

        $q->whereHas('report', function ($w) use ($request, $bidIds) {
            if ($from = $request->date('from')) {
                $w->whereDate('report_date', '>=', $from);
            }
            if ($to = $request->date('to')) {
                $w->whereDate('report_date', '<=', $to);
            }
            if ($bidIds) {
                $w->whereIn('bidang_id', $bidIds);
            }
        });

        $header = array_merge(['id'], $this->cols, ['pegawai']);
        $rows = [$header];
        foreach ($q->get() as $it) {
            $rep = $it->report;
            $date = $rep?->report_date;
            $dateStr = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : substr((string) $date, 0, 10);
            $rows[] = [
                $it->id,
                $dateStr,
                $it->category?->name,
                $rep?->bidang?->name,
                $it->subBidang?->name,
                $it->jenisLayanan?->name,
                (int) ($it->jumlah ?? 1),
                $it->time ? substr((string) $it->time, 0, 5) : null,
                $it->applicant_name,
                $it->gender,
                $it->nib,
                $it->company,
                $it->phone,
                $it->email,
                $it->purpose,
                $it->location,
                $this->intOrNull($it->berkas_masuk),
                $this->intOrNull($it->perlu_perbaikan),
                $this->intOrNull($it->proses),
                $this->intOrNull($it->selesai),
                (int) ($rep?->violations_count ?? 0),
                $it->complaint,
                $it->solution,
                $it->notes,
                $rep?->user?->name,
            ];
        }

        $stamp = now()->format('Ymd-Hi');

        return $this->xlsxResponse(Xlsx::build(['Aktivitas' => $rows]), "aktivitas-{$stamp}.xlsx");
    }

    /** Ekspor khusus daftar Pelayanan & Pengawasan sub bidang Penanaman Modal. */
    public function penanamanModalExport(Request $request): Response
    {
        $bidangId = Bidang::where('name', 'like', '%Penanaman Modal%')->value('id');
        $subId = SubBidang::where('name', 'like', '%Penanaman Modal%')
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->value('id');
        $catIds = Category::whereIn('slug', ['pelayanan', 'pengawasan'])->pluck('id')->all();

        $request->merge([
            'sub_bidang_id' => array_values(array_filter([$subId])),
            'category_id' => $catIds,
            'all' => 1, // report lintas unit
        ]);

        return $this->export($request);
    }

    /** Impor aktivitas dari .xlsx / .csv. Tersedia untuk semua pegawai (ter-scope ke dirinya). */
    public function import(Request $request): JsonResponse
    {
        // Catatan: tidak pakai rule `mimes:xlsx` karena .xlsx (zip) sering ditebak
        // sebagai application/zip oleh mime guesser. Cek ekstensi manual saja.
        $request->validate([
            'file' => 'required|file|max:8192',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return response()->json(['message' => 'Format file harus .xlsx atau .csv.'], 422);
        }
        $rows = in_array($ext, ['csv', 'txt'], true)
            ? $this->readCsv($file->getRealPath())
            : Xlsx::read($file->getRealPath());

        if (count($rows) < 2) {
            return response()->json(['message' => 'File kosong atau tidak ada baris data.'], 422);
        }

        // Pemetaan posisi kolom dari baris header.
        $map = [];
        foreach (($rows[0] ?? []) as $i => $h) {
            $key = $this->normKey((string) $h);
            $key = $this->synonyms[$key] ?? $key;
            if (in_array($key, $this->cols, true) && ! isset($map[$key])) {
                $map[$key] = $i;
            }
        }
        if (! isset($map['tanggal']) || ! isset($map['kategori'])) {
            return response()->json(['message' => 'Header wajib memuat kolom "tanggal" dan "kategori". Unduh template untuk format yang benar.'], 422);
        }

        // Lookup master data (case-insensitive).
        $catMap = [];
        foreach (Category::all(['id', 'name']) as $c) {
            $catMap[$this->lc($c->name)] = $c->id;
        }
        $bidMap = [];
        foreach (Bidang::all(['id', 'name']) as $b) {
            $bidMap[$this->lc($b->name)] = $b->id;
        }
        $subMap = [];
        foreach (SubBidang::all(['id', 'name', 'bidang_id']) as $s) {
            $k = $this->lc($s->name);
            $subMap[$k] ??= ['id' => $s->id, 'bidang_id' => $s->bidang_id];
        }
        $jlMap = [];
        foreach (JenisLayanan::all(['id', 'name', 'bidang_id', 'sub_bidang_id']) as $j) {
            $jlMap[$this->lc($j->name)][] = ['id' => $j->id, 'bidang_id' => $j->bidang_id, 'sub_bidang_id' => $j->sub_bidang_id];
        }

        $user = $request->user();
        $created = 0;
        $errors = [];

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $row = $rows[$i];
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $line = $i + 1;
            $get = fn (string $key) => isset($map[$key], $row[$map[$key]]) ? trim((string) $row[$map[$key]]) : '';

            try {
                $catName = $get('kategori');
                $dateRaw = $get('tanggal');
                if ($catName === '' || $dateRaw === '') {
                    throw new \RuntimeException('Tanggal dan Kategori wajib diisi.');
                }
                $catId = $catMap[$this->lc($catName)] ?? null;
                if (! $catId) {
                    throw new \RuntimeException("Kategori \"$catName\" tidak ditemukan.");
                }
                $date = $this->parseDate($dateRaw);
                if (! $date) {
                    throw new \RuntimeException("Tanggal \"$dateRaw\" tidak valid (pakai YYYY-MM-DD).");
                }

                $bidId = null;
                if (($u = $get('unit_bidang')) !== '') {
                    $bidId = $bidMap[$this->lc($u)] ?? null;
                    if (! $bidId) {
                        throw new \RuntimeException("Unit/Bidang \"$u\" tidak ditemukan.");
                    }
                }
                $subId = null;
                if (($sb = $get('sub_bidang')) !== '') {
                    $m = $subMap[$this->lc($sb)] ?? null;
                    if (! $m) {
                        throw new \RuntimeException("Sub Bidang \"$sb\" tidak ditemukan.");
                    }
                    $subId = $m['id'];
                    $bidId = $m['bidang_id'] ?: $bidId;
                }
                $jlId = null;
                if (($jl = $get('jenis_layanan')) !== '') {
                    $name = $this->stripParent($jl);
                    $cands = $jlMap[$this->lc($name)] ?? [];
                    $jlId = $this->pickJl($cands, $bidId, $subId);
                    if (! $jlId) {
                        throw new \RuntimeException("Jenis Layanan \"$jl\" tidak ditemukan.");
                    }
                }

                // Kunci ke penempatan user (samakan dengan store aktivitas biasa).
                $bidangId = $user->bidang_id ?: $bidId;
                if ($user->default_sub_bidang_id) {
                    $subId = $user->default_sub_bidang_id;
                }
                $title = $this->titleForBidang($bidangId, $date);
                $violations = $this->intOrNull($get('jumlah_pelanggaran'));

                $report = Report::firstOrCreate(
                    ['user_id' => $user->id, 'category_id' => $catId, 'report_date' => $date],
                    ['bidang_id' => $bidangId, 'title' => $title, 'status' => 'draft']
                );
                $dirty = false;
                if (! $report->bidang_id && $bidangId) {
                    $report->bidang_id = $bidangId;
                    $dirty = true;
                }
                if ($report->title !== $title) {
                    $report->title = $title;
                    $dirty = true;
                }
                if ($violations !== null) {
                    $report->violations_count = $violations;
                    $dirty = true;
                }
                if ($dirty) {
                    $report->save();
                }

                ReportItem::create([
                    'report_id' => $report->id,
                    'category_id' => $catId,
                    'sub_bidang_id' => $subId,
                    'jenis_layanan_id' => $jlId,
                    'jumlah' => max(1, (int) ($get('jumlah') ?: 1)),
                    'time' => $this->parseTime($get('waktu')),
                    'location' => $get('lokasi') ?: null,
                    'notes' => $get('catatan') ?: null,
                    'nib' => $get('nib') ?: null,
                    'applicant_name' => $get('nama_pemohon') ?: null,
                    'gender' => $this->normGender($get('jenis_kelamin')),
                    'company' => $get('perusahaan') ?: null,
                    'phone' => $get('telepon') ?: null,
                    'email' => $get('email') ?: null,
                    'purpose' => $get('keperluan') ?: null,
                    'complaint' => $get('pertanyaan_aduan') ?: null,
                    'solution' => $get('solusi') ?: null,
                    'berkas_masuk' => $this->intOrNull($get('berkas_masuk')),
                    'perlu_perbaikan' => $this->intOrNull($get('perlu_perbaikan')),
                    'proses' => $this->intOrNull($get('proses')),
                    'selesai' => $this->intOrNull($get('selesai')),
                    'sort_order' => ($report->items()->max('sort_order') ?? 0) + 1,
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Baris $line: ".$e->getMessage();
            }
        }

        return response()->json([
            'created' => $created,
            'errors' => array_slice($errors, 0, 50),
            'error_count' => count($errors),
        ]);
    }

    // ---- Builders untuk template -------------------------------------------------

    protected function exampleRows($cats, $jls): array
    {
        $today = now()->toDateString();
        $rows = [];

        $jlFor = function ($cat) use ($jls) {
            $j = $jls->firstWhere('category_id', $cat?->id) ?: $jls->first();

            return $j ? (($j->parent ? $j->parent->name.' › ' : '').$j->name) : '';
        };
        $unitFor = fn ($cat) => $cat?->subBidang?->name ?: ($cat?->bidang?->name ?: 'Sekretariat');

        // Contoh 1: kategori rekap jumlah (mis. Kehadiran Pemohon MPP).
        if ($c = $cats->firstWhere('is_count_only', true)) {
            $rows[] = $this->blankRow([
                'tanggal' => $today, 'kategori' => $c->name, 'unit_bidang' => $unitFor($c),
                'jenis_layanan' => $jlFor($c), 'jumlah' => 25,
            ]);
        }
        // Contoh 2: kategori perizinan (input 4 tahap).
        if ($c = $cats->firstWhere('is_perizinan', true)) {
            $rows[] = $this->blankRow([
                'tanggal' => $today, 'kategori' => $c->name, 'unit_bidang' => $unitFor($c),
                'jenis_layanan' => $jlFor($c), 'jumlah' => 1,
                'berkas_masuk' => 10, 'perlu_perbaikan' => 2, 'proses' => 5, 'selesai' => 3,
            ]);
        }
        // Contoh 3: kategori pelayanan (form lengkap dengan data pemohon).
        $svc = $cats->first(fn ($c) => $c->is_service && ! $c->is_perizinan && ! $c->is_count_only);
        if ($svc) {
            $rows[] = $this->blankRow([
                'tanggal' => $today, 'kategori' => $svc->name, 'unit_bidang' => $unitFor($svc),
                'jenis_layanan' => $jlFor($svc), 'jumlah' => 1, 'waktu' => '09:30',
                'nama_pemohon' => 'Budi Santoso', 'jenis_kelamin' => 'L', 'nib' => '1234567890123',
                'perusahaan' => 'PT Maju Jaya', 'telepon' => '081234567890', 'email' => 'budi@example.com',
                'keperluan' => 'Konsultasi perizinan', 'pertanyaan_aduan' => 'Bagaimana alur OSS?', 'solusi' => 'Diarahkan ke loket OSS.',
            ]);
        }
        // Contoh 4: kategori pelanggaran (bila ada).
        if ($c = $cats->firstWhere('is_violation', true)) {
            $rows[] = $this->blankRow([
                'tanggal' => $today, 'kategori' => $c->name, 'unit_bidang' => $unitFor($c),
                'jumlah' => 1, 'jumlah_pelanggaran' => 3, 'lokasi' => 'Jl. Tunjungan', 'catatan' => 'Razia rutin.',
            ]);
        }

        // Selalu sediakan minimal 1 baris contoh.
        if (! $rows && ($c = $cats->first())) {
            $rows[] = $this->blankRow(['tanggal' => $today, 'kategori' => $c->name, 'unit_bidang' => $unitFor($c), 'jumlah' => 1]);
        }

        return $rows;
    }

    /** Bangun satu baris template sesuai urutan $this->cols dari pasangan key=>value. */
    protected function blankRow(array $values): array
    {
        return array_map(fn ($col) => $values[$col] ?? null, $this->cols);
    }

    protected function petunjukRows(?Category $cat = null): array
    {
        $rows = [
            [$cat ? 'PETUNJUK IMPOR — KATEGORI: '.mb_strtoupper($cat->name) : 'PETUNJUK IMPOR AKTIVITAS'],
            [''],
            ['1. Isi data pada sheet "Aktivitas". Baris pertama (judul kolom) JANGAN diubah/dihapus.'],
            ['2. Hapus baris contoh sebelum impor, atau biarkan & sesuaikan.'],
            ['3. Kolom WAJIB: tanggal (format YYYY-MM-DD) dan kategori.'],
            ['4. Nilai kategori / unit_bidang / sub_bidang / jenis_layanan harus PERSIS sama dengan'],
            ['   nama pada sheet referensi (Kategori, Jenis Layanan, dst). Tidak case-sensitive.'],
            ['5. jenis_kelamin: L atau P. waktu: format JJ:MM (mis. 09:30).'],
            ['6. Kolom berkas_masuk/perlu_perbaikan/proses/selesai hanya untuk kategori perizinan.'],
            ['7. Kolom jumlah_pelanggaran hanya untuk kategori pelanggaran.'],
            ['8. Setiap baris akan dibuat sebagai aktivitas BARU (impor bersifat menambah, bukan menimpa).'],
            ['9. Unit/sub-bidang aktivitas otomatis mengikuti penempatan akun pengunggah.'],
            ['10. Kolom "id" & "pegawai" pada hasil ekspor diabaikan saat impor.'],
        ];

        if ($cat) {
            $tipe = $cat->is_perizinan ? 'isi kolom berkas_masuk/perlu_perbaikan/proses/selesai'
                : ($cat->is_count_only ? 'isi kolom jumlah (banyaknya pemohon)'
                    : ($cat->is_violation ? 'isi kolom jumlah_pelanggaran, lokasi, catatan'
                        : ($cat->is_service ? 'isi data pemohon (nama, jenis_kelamin, nib, dll)' : 'isi catatan/keperluan')));
            $rows[] = [''];
            $rows[] = ['Catatan kategori "'.$cat->name.'": '.$tipe.'.'];
        }

        return $rows;
    }

    protected function kategoriRefRows($cats): array
    {
        $rows = [['ID', 'Nama', 'Cakupan', 'Tipe']];
        foreach ($cats as $c) {
            $tipe = $c->is_perizinan ? 'Perizinan (4 tahap)'
                : ($c->is_count_only ? 'Rekap jumlah'
                    : ($c->is_violation ? 'Pelanggaran'
                        : ($c->is_service ? 'Pelayanan (form lengkap)' : 'Umum')));
            $rows[] = [$c->id, $c->name, $c->subBidang?->name ?: ($c->bidang?->name ?: 'Global (semua unit)'), $tipe];
        }

        return $rows;
    }

    // ---- Helpers -----------------------------------------------------------------

    protected function readCsv(string $path): array
    {
        $out = [];
        $h = fopen($path, 'r');
        if (! $h) {
            return [];
        }
        while (($c = fgetcsv($h, 0, ',', '"', '\\')) !== false) {
            $out[] = array_map(fn ($v) => trim((string) $v), $c);
        }
        fclose($h);
        if (isset($out[0][0])) {
            $out[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $out[0][0]); // buang BOM
        }

        return $out;
    }

    protected function normKey(string $h): string
    {
        $h = strtolower(trim($h));
        $h = preg_replace('/\(.*?\)/', '', $h);
        $h = preg_replace('/[^a-z0-9]+/', '_', $h);

        return trim((string) $h, '_');
    }

    protected function lc(?string $s): string
    {
        return mb_strtolower(trim((string) $s));
    }

    protected function stripParent(string $name): string
    {
        if (str_contains($name, '›')) {
            $parts = explode('›', $name);

            return trim(end($parts));
        }

        return trim($name);
    }

    protected function pickJl(array $cands, ?int $bidId, ?int $subId): ?int
    {
        foreach ($cands as $c) {
            if ($subId && (int) $c['sub_bidang_id'] === $subId) {
                return $c['id'];
            }
        }
        foreach ($cands as $c) {
            if ($bidId && (int) $c['bidang_id'] === $bidId && ! $c['sub_bidang_id']) {
                return $c['id'];
            }
        }
        foreach ($cands as $c) {
            if (! $c['bidang_id'] && ! $c['sub_bidang_id']) {
                return $c['id'];
            }
        }

        return $cands[0]['id'] ?? null;
    }

    protected function parseDate(string $raw): ?string
    {
        $raw = trim($raw);
        try {
            if (preg_match('/^\d{4}-\d{1,2}-\d{1,2}/', $raw)) {
                return Carbon::parse($raw)->format('Y-m-d');
            }
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $raw, $m)) {
                return Carbon::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]))->format('Y-m-d');
            }

            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function parseTime(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^(\d{1,2})[:.](\d{2})/', $raw, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h <= 23 && $min <= 59) {
                return sprintf('%02d:%02d', $h, $min);
            }
        }

        return null;
    }

    protected function normGender(string $raw): ?string
    {
        $g = mb_strtolower(trim($raw));
        if ($g === '') {
            return null;
        }
        if (str_starts_with($g, 'l')) {
            return 'L';
        }
        if (str_starts_with($g, 'p')) {
            return 'P';
        }

        return null;
    }

    protected function intOrNull($raw): ?int
    {
        $s = trim((string) $raw);

        return $s !== '' && is_numeric($s) ? (int) $s : null;
    }

    protected function titleForBidang(?int $bidangId, ?string $date = null): string
    {
        $bidangName = $bidangId ? Bidang::where('id', $bidangId)->value('name') : null;
        $base = 'LAPORAN AKTIVITAS KINERJA '.mb_strtoupper($bidangName ?: 'DPMPTSP');
        if (! $date) {
            return $base;
        }
        try {
            $dt = Carbon::parse($date);
        } catch (\Throwable $e) {
            return $base;
        }
        $months = [
            1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL', 5 => 'MEI', 6 => 'JUNI',
            7 => 'JULI', 8 => 'AGUSTUS', 9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
        ];

        return $base.' '.$dt->day.' '.$months[(int) $dt->month].' '.$dt->year;
    }

    protected function xlsxResponse(string $binary, string $filename): Response
    {
        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => strlen($binary),
        ]);
    }
}
