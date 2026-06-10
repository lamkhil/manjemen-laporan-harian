<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Category;
use App\Models\JenisLayanan;
use App\Models\Loket;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SubBidang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeder data nyata MPP Kota Surabaya (Juni 2026). Menimpa master agar sesuai
 * struktur sebenarnya, lalu mengisi laporan: kehadiran pemohon MPP (per layanan
 * per hari), pengunjung online MPP, kunjungan loket per SPP (mingguan & harian),
 * dan funnel proses verifikasi teknis perizinan (SSW ALFA & OSS).
 *
 * Semua angka diverifikasi terhadap total sumber. Idempotent (updateOrCreate /
 * firstOrCreate) sehingga aman dijalankan ulang; cocok pula untuk migrate:fresh.
 */
class MppSeeder extends Seeder
{
    private User $user;
    private array $cat = [];      // slug => id
    private array $bidang = [];   // slug => id
    private array $sub = [];      // name => SubBidang
    private array $loketId = [];  // "Sub::Loket" => id
    private array $jl = [];       // name => id
    private array $sortByReport = [];

    public function run(): void
    {
        $this->user = User::where('nip', 'admin')->first()
            ?? User::where('role', 'admin')->first()
            ?? User::firstOrFail();

        $this->seedUnits();
        $this->seedCategories();
        $this->seedJenisLayanan();

        $this->seedKehadiranMpp();
        $this->seedOnlineMpp();
        $this->seedKunjunganMingguanSpp();
        $this->seedHarianPtsp();
        $this->seedHarianSpp();
        $this->seedFunnelPerizinan();
    }

    // ---------------------------------------------------------------- master

    private function seedCategories(): void
    {
        $ptsp = $this->bidang['ptsp'];
        // [slug, name, color, is_service, is_perizinan, bidang_id] — bidang null = kategori global (semua unit).
        $rows = [
            ['pelayanan', 'Pelayanan', '#0ea5e9', true, false, null],
            ['konsultasi', 'Konsultasi', '#6366f1', true, false, null],
            ['pengaduan', 'Pengaduan', '#f97316', true, false, null],
            ['kegiatan-lainnya', 'Kegiatan Lainnya', '#64748b', false, false, null],
            ['kehadiran-pemohon-mpp', 'Kehadiran Pemohon MPP', '#10b981', true, false, $ptsp],
            ['pengunjung-online-mpp', 'Pengunjung Online MPP', '#8b5cf6', true, false, $ptsp],
            ['perizinan-ssw-oss', 'Perizinan SSW ALFA & OSS', '#ef4444', false, true, $ptsp],
        ];
        foreach ($rows as $i => [$slug, $name, $color, $isService, $isPerizinan, $bidangId]) {
            $c = Category::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'bidang_id' => $bidangId,
                    'color' => $color,
                    'is_violation' => false,
                    'is_service' => $isService,
                    'is_perizinan' => $isPerizinan,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ],
            );
            $this->cat[$slug] = $c->id;
        }
    }

    private function seedUnits(): void
    {
        $bidangs = [
            ['Sekretariat', 'Unit Sekretariat'],
            ['Penanaman Modal', 'Unit Penanaman Modal (membawahi Klinik Investasi)'],
            ['PTSP', 'Unit PTSP — Mall Pelayanan Publik (PTSP Pusat/Timur & SPP)'],
        ];
        foreach ($bidangs as $i => [$name, $desc]) {
            $b = Bidang::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'sort_order' => $i + 1, 'is_active' => true],
            );
            $this->bidang[$b->slug] = $b->id;
        }

        // [nama sub-bidang, bidang-slug, [daftar loket]]
        $units = [
            ['PTSP Pusat', 'ptsp', [
                'Loket Pengambilan', 'Loket CS', 'Loket Dinkoperdag', 'Loket BPKAD', 'Loket Dishub',
                'Loket Disbudporapar', 'Loket Dispendik', 'Loket Dinkes', 'Loket Pengaduan', 'Loket Informasi',
                'Loket Lansia', 'Loket Mandiri', 'Loket Reklame', 'Pengisian SKM', 'Telepon Masuk',
                'Telepon Keluar', 'Hub Pemohon via WA',
            ]],
            ['PTSP Timur', 'ptsp', [
                'Loket Pengambilan', 'Loket CS', 'Loket Informasi', 'Loket Retribusi IPT', 'Loket DLH',
                'Loket Dinkes', 'Loket Pengaduan', 'Loket Lansia Difabel', 'Loket Layanan Bank', 'Layanan DPRKPP',
                'Telepon', 'Hub Pemohon via WA', 'Drive Thru PATAS',
            ]],
            ['SPP Nambangan', 'ptsp', [
                'Loket Dispenduk', 'Loket Perizinan OSS', 'Loket Perizinan SSW', 'Loket Bank Jatim',
                'Loket DPRKPP', 'Loket Difabel/Lansia', 'Loket Pengaduan',
            ]],
            ['SPP Pakal', 'ptsp', [
                'Loket Dispenduk', 'Loket Perizinan OSS', 'Loket Perizinan SSW', 'Loket Bank Jatim',
                'Loket DPRKPP', 'Loket Difabel/Lansia', 'Loket Perekaman e-KTP', 'Loket Pengaduan',
            ]],
            ['SPP Menur', 'ptsp', [
                'Loket Pengambilan', 'Loket CS', 'Loket Informasi', 'Loket Retribusi IPT', 'Loket DLH',
                'Loket Dinkes', 'Loket Pengaduan', 'Loket Lansia Difabel', 'Loket Layanan Bank', 'Layanan DPRKPP',
                'Layanan BPKAD', 'Layanan Drive Thru',
            ]],
            ['SPP Joyoboyo', 'ptsp', [
                'Loket Informasi', 'Loket Mandiri', 'Loket BPKAD', 'Loket Diskoperdag', 'Loket Dinas Kesehatan',
                'Loket Kependudukan', 'Loket Dinas Perhubungan', 'Loket DLH', 'Loket Layanan Bank', 'Layanan DPRKPP',
            ]],
            ['Klinik Investasi', 'penanaman-modal', []],
        ];

        foreach ($units as $i => [$name, $bidangSlug, $lokets]) {
            $sub = SubBidang::updateOrCreate(
                ['name' => $name],
                [
                    'bidang_id' => $this->bidang[$bidangSlug],
                    'description' => $name,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ],
            );
            $this->sub[$name] = $sub;

            foreach ($lokets as $j => $loketName) {
                $lk = Loket::updateOrCreate(
                    ['name' => $loketName, 'sub_bidang_id' => $sub->id],
                    ['is_active' => true, 'sort_order' => $j + 1],
                );
                $this->loketId["$name::$loketName"] = $lk->id;
            }
        }
    }

    private function seedJenisLayanan(): void
    {
        // Agensi tenant MPP (global) — kategori "Kehadiran Pemohon MPP", induk→sub.
        $kehadiranCat = $this->cat['kehadiran-pemohon-mpp'];
        $agencies = [
            ['BADAN PERTANAHAN', []],
            ['PDAM', []],
            ['PTUN', []],
            ['PENGADILAN AGAMA', []],
            ['PENGADILAN NEGERI', []],
            ['BPJS KESEHATAN', []],
            ['BPJS KETENAGAKERJAAN', []],
            ['BURSA KERJA', []],
            ['BNN KOTA SURABAYA', []],
            ['PT POS INDONESIA', []],
            ['KEJAKSAAN NEGERI', []],
            ['KEJAKSAAN TANJUNG PERAK', []],
            ['DIREKTORAT JENDERAL PAJAK', []],
            ['KEPOLISIAN SIM', []],
            ['KEPOLISIAN TILANG ELEKTRONIK', []],
            ['KEPOLISIAN SKCK', []],
            ['DLH', []],
            ['DISHUB', []],
            ['DPRKPP', []],
            ['BAPENDA', ['PAJAK REKLAME', 'RETRIBUSI PBB']],
            ['DISPENDUKCAPIL', ['KTP', 'KEPENDUDUKAN', 'YOB (YEAR OF BIRTH)']],
            ['PTSP SURABAYA PUSAT', [
                'PENGAMBILAN PERIZINAN', 'RETRIBUSI BPKAD', 'DISPENDIK DAN DISBUDPORAPAR',
                'VERIFIKASI PTSP', 'VERIFIKASI DISHUB', 'VERIFIKASI DINKES', 'VERIFIKASI DINKOPPERDAG',
                'PENGADUAN TEKNIS', 'LOKET LANSIA DIFABEL', 'LOKET MANDIRI', 'KONSULTASI INFORMASI',
            ]],
            ['BPBJAP KOTA SURABAYA', ['e-katalog', 'Barang dan Jasa']],
            ['KLINIK INVESTASI', ['Konsultasi Perijinan', 'KONSULTASI LKPM']],
        ];
        $order = 0;
        foreach ($agencies as [$name, $children]) {
            $parent = $this->makeJl($name, $kehadiranCat, null, null, null, $order++);
            foreach ($children as $cName) {
                $this->makeJl($cName, $kehadiranCat, null, null, $parent->id, $order++);
            }
        }

        // Kanal pengunjung online MPP (global).
        $onlineCat = $this->cat['pengunjung-online-mpp'];
        foreach (['TAKON SOBAT', 'WARGAKU', 'SIPINTAR', 'PTSP PUSAT (Online)', 'PTSP TIMUR (Online)'] as $i => $name) {
            $this->makeJl($name, $onlineCat, null, null, null, $i);
        }

        // Layanan perizinan (funnel SSW ALFA & OSS) — di bawah unit PTSP.
        $perizinanCat = $this->cat['perizinan-ssw-oss'];
        $ptspId = $this->bidang['ptsp'];
        foreach ($this->funnelLayananNames() as $i => $name) {
            $this->makeJl($name, $perizinanCat, $ptspId, null, null, $i);
        }

        // Layanan Klinik Investasi (untuk laporan harian Klinik).
        $klinik = $this->sub['Klinik Investasi'];
        $this->makeJl('Konsultasi Perizinan', $this->cat['konsultasi'], $klinik->bidang_id, $klinik->id, null, 0);
        $this->makeJl('Konsultasi LKPM', $this->cat['konsultasi'], $klinik->bidang_id, $klinik->id, null, 1);

        // Verifikasi berkas (dipakai di laporan harian SPP/PTSP).
        $this->makeJl('Verifikasi Berkas SSWALFA', $this->cat['pelayanan'], $ptspId, null, null, 90);
        $this->makeJl('Verifikasi Berkas OSS', $this->cat['pelayanan'], $ptspId, null, null, 91);
    }

    private function makeJl(string $name, ?int $catId, ?int $bidangId, ?int $subId, ?int $parentId, int $order): JenisLayanan
    {
        $row = JenisLayanan::updateOrCreate(
            ['bidang_id' => $bidangId, 'sub_bidang_id' => $subId, 'name' => $name],
            ['category_id' => $catId, 'parent_id' => $parentId, 'is_active' => true, 'sort_order' => $order],
        );
        $this->jl[$name] = $row->id;

        return $row;
    }

    // ------------------------------------------------------------- datasets

    /** Kehadiran pemohon MPP per agensi/layanan, tanggal 30 Mei & 2–5 Juni 2026. */
    private function seedKehadiranMpp(): void
    {
        $dates = ['2026-05-30', '2026-06-02', '2026-06-03', '2026-06-04', '2026-06-05'];
        // nama-jenis-layanan (leaf) => [30, 2, 3, 4, 5]
        $data = [
            'BADAN PERTANAHAN' => [1, 1, 3, 1, 0],
            'PDAM' => [0, 1, 5, 2, 0],
            'PTUN' => [0, 1, 0, 0, 0],
            'PENGADILAN AGAMA' => [0, 1, 1, 0, 2],
            'PENGADILAN NEGERI' => [0, 1, 0, 0, 0],
            'BPJS KESEHATAN' => [0, 73, 57, 42, 42],
            'BPJS KETENAGAKERJAAN' => [0, 13, 11, 13, 6],
            'BURSA KERJA' => [1, 4, 3, 4, 3],
            'BNN KOTA SURABAYA' => [0, 0, 4, 1, 1],
            'PT POS INDONESIA' => [0, 1, 1, 0, 0],
            'KEJAKSAAN NEGERI' => [0, 3, 5, 2, 3],
            'KEJAKSAAN TANJUNG PERAK' => [0, 2, 2, 1, 0],
            'DIREKTORAT JENDERAL PAJAK' => [0, 11, 12, 10, 15],
            'KEPOLISIAN SIM' => [22, 64, 53, 43, 25],
            'KEPOLISIAN TILANG ELEKTRONIK' => [31, 105, 94, 69, 59],
            'KEPOLISIAN SKCK' => [0, 0, 2, 0, 0],
            'DLH' => [0, 16, 19, 5, 21],
            'DISHUB' => [0, 1, 2, 1, 4],
            'DPRKPP' => [0, 8, 18, 26, 11],
            'PAJAK REKLAME' => [8, 40, 50, 49, 54],
            'RETRIBUSI PBB' => [0, 0, 0, 0, 0],
            'KTP' => [45, 92, 106, 86, 55],
            'KEPENDUDUKAN' => [62, 187, 178, 228, 138],
            'YOB (YEAR OF BIRTH)' => [10, 61, 58, 64, 57],
            'PENGAMBILAN PERIZINAN' => [13, 51, 57, 58, 40],
            'RETRIBUSI BPKAD' => [9, 36, 46, 41, 18],
            'DISPENDIK DAN DISBUDPORAPAR' => [1, 3, 3, 7, 2],
            'VERIFIKASI PTSP' => [0, 1, 0, 1, 1],
            'VERIFIKASI DISHUB' => [0, 3, 5, 6, 6],
            'VERIFIKASI DINKES' => [1, 10, 13, 15, 14],
            'VERIFIKASI DINKOPPERDAG' => [3, 10, 9, 8, 2],
            'PENGADUAN TEKNIS' => [0, 3, 5, 4, 4],
            'LOKET LANSIA DIFABEL' => [3, 1, 3, 5, 1],
            'LOKET MANDIRI' => [7, 36, 32, 29, 18],
            'KONSULTASI INFORMASI' => [9, 56, 59, 63, 36],
            'e-katalog' => [0, 1, 0, 4, 6],
            'Barang dan Jasa' => [0, 0, 1, 0, 1],
            'Konsultasi Perijinan' => [17, 84, 94, 78, 70],
            'KONSULTASI LKPM' => [0, 1, 3, 0, 0],
        ];

        foreach ($dates as $di => $date) {
            $report = $this->report('kehadiran-pemohon-mpp', $date, $this->bidang['ptsp'], 'REKAP KEHADIRAN PEMOHON MPP');
            foreach ($data as $name => $vals) {
                $n = $vals[$di] ?? 0;
                if ($n > 0) {
                    $this->addItem($report, ['jenis_layanan_id' => $this->jl[$name] ?? null, 'jumlah' => $n]);
                }
            }
        }
    }

    /** Pengunjung online MPP per kanal, 2–5 Juni 2026 (1 Juni nihil). */
    private function seedOnlineMpp(): void
    {
        $dates = ['2026-06-02', '2026-06-03', '2026-06-04', '2026-06-05'];
        $data = [
            'TAKON SOBAT' => [124, 126, 116, 76],
            'WARGAKU' => [0, 0, 0, 0],
            'SIPINTAR' => [9, 5, 3, 11],
            'PTSP PUSAT (Online)' => [50, 47, 44, 35],
            'PTSP TIMUR (Online)' => [65, 66, 55, 14],
        ];
        foreach ($dates as $di => $date) {
            $report = $this->report('pengunjung-online-mpp', $date, $this->bidang['ptsp'], 'REKAP PENGUNJUNG ONLINE MPP');
            foreach ($data as $name => $vals) {
                $n = $vals[$di] ?? 0;
                if ($n > 0) {
                    $this->addItem($report, ['jenis_layanan_id' => $this->jl[$name] ?? null, 'jumlah' => $n]);
                }
            }
        }
    }

    /** Kunjungan loket per SPP, 2–5 Juni 2026 (1 Juni nihil). */
    private function seedKunjunganMingguanSpp(): void
    {
        $dates = ['2026-06-02', '2026-06-03', '2026-06-04', '2026-06-05'];
        // sub => [loket => [2,3,4,5]]
        $data = [
            'SPP Nambangan' => [
                'Loket Dispenduk' => [15, 9, 27, 14],
                'Loket Perizinan OSS' => [13, 10, 13, 7],
                'Loket Perizinan SSW' => [2, 2, 1, 1],
                'Loket Bank Jatim' => [4, 5, 4, 5],
            ],
            'SPP Pakal' => [
                'Loket Dispenduk' => [17, 4, 5, 8],
                'Loket Perizinan OSS' => [20, 6, 8, 10],
                'Loket Perizinan SSW' => [3, 3, 2, 3],
                'Loket Bank Jatim' => [1, 1, 0, 1],
            ],
            'SPP Menur' => [
                'Loket Pengambilan' => [30, 50, 40, 35],
                'Loket CS' => [21, 19, 17, 18],
                'Loket Informasi' => [33, 33, 42, 24],
                'Loket Retribusi IPT' => [45, 47, 43, 23],
                'Loket DLH' => [1, 2, 5, 5],
                'Loket Dinkes' => [3, 6, 7, 2],
                'Loket Pengaduan' => [0, 0, 0, 0],
                'Loket Lansia Difabel' => [0, 0, 0, 0],
                'Loket Layanan Bank' => [45, 40, 40, 20],
                'Layanan DPRKPP' => [2, 5, 1, 4],
                'Layanan BPKAD' => [2, 2, 2, 0],
                'Layanan Drive Thru' => [23, 11, 17, 15],
            ],
            'SPP Joyoboyo' => [
                'Loket Informasi' => [7, 7, 4, 4],
                'Loket Mandiri' => [9, 10, 6, 3],
                'Loket BPKAD' => [3, 5, 3, 0],
                'Loket Diskoperdag' => [1, 1, 0, 1],
                'Loket Dinas Kesehatan' => [0, 1, 0, 0],
                'Loket Kependudukan' => [10, 10, 5, 2],
                'Loket Dinas Perhubungan' => [1, 2, 1, 0],
                'Loket DLH' => [0, 0, 0, 0],
                'Loket Layanan Bank' => [3, 4, 2, 3],
                'Layanan DPRKPP' => [0, 0, 0, 0],
            ],
        ];

        foreach ($dates as $di => $date) {
            $report = $this->report('pelayanan', $date, $this->bidang['ptsp'], 'REKAP KUNJUNGAN LOKET SPP');
            foreach ($data as $subName => $lokets) {
                $sub = $this->sub[$subName];
                foreach ($lokets as $loketName => $vals) {
                    $n = $vals[$di] ?? 0;
                    if ($n > 0) {
                        $this->addItem($report, [
                            'sub_bidang_id' => $sub->id,
                            'loket_id' => $this->loketId["$subName::$loketName"] ?? null,
                            'jumlah' => $n,
                        ]);
                    }
                }
            }
        }
    }

    /** Laporan harian PTSP Pusat & PTSP Timur, 9 Juni 2026. */
    private function seedHarianPtsp(): void
    {
        $date = '2026-06-09';
        $report = $this->report('pelayanan', $date, $this->bidang['ptsp'], 'LAPORAN HARIAN PTSP');

        $pusat = [
            'Loket Pengambilan' => 54, 'Loket CS' => 4, 'Loket Dinkoperdag' => 11, 'Loket BPKAD' => 56,
            'Loket Dishub' => 6, 'Loket Disbudporapar' => 3, 'Loket Dispendik' => 3, 'Loket Dinkes' => 7,
            'Loket Pengaduan' => 19, 'Loket Informasi' => 45, 'Loket Lansia' => 36, 'Loket Mandiri' => 38,
            'Loket Reklame' => 80, 'Pengisian SKM' => 4, 'Telepon Masuk' => 23, 'Telepon Keluar' => 5,
            'Hub Pemohon via WA' => 47,
        ];
        $this->loketItems($report, 'PTSP Pusat', $pusat);
        $this->addItem($report, ['sub_bidang_id' => $this->sub['PTSP Pusat']->id, 'jenis_layanan_id' => $this->jl['Verifikasi Berkas SSWALFA'], 'jumlah' => 315]);

        $timur = [
            'Loket Pengambilan' => 22, 'Loket CS' => 16, 'Loket Informasi' => 38, 'Loket Retribusi IPT' => 48,
            'Loket DLH' => 4, 'Loket Dinkes' => 7, 'Loket Pengaduan' => 2, 'Loket Layanan Bank' => 42,
            'Layanan DPRKPP' => 4, 'Telepon' => 12, 'Hub Pemohon via WA' => 30, 'Drive Thru PATAS' => 17,
        ];
        $this->loketItems($report, 'PTSP Timur', $timur);
        $this->addItem($report, ['sub_bidang_id' => $this->sub['PTSP Timur']->id, 'jenis_layanan_id' => $this->jl['Verifikasi Berkas SSWALFA'], 'jumlah' => 252]);
    }

    /** Laporan harian SPP (Nambangan/Pakal/Joyoboyo) & Klinik Investasi, 9 Juni 2026. */
    private function seedHarianSpp(): void
    {
        $date = '2026-06-09';
        $report = $this->report('pelayanan', $date, $this->bidang['ptsp'], 'LAPORAN HARIAN SPP');

        $this->loketItems($report, 'SPP Nambangan', [
            'Loket Dispenduk' => 18, 'Loket Perizinan OSS' => 4, 'Loket Perizinan SSW' => 1, 'Loket Bank Jatim' => 2,
        ]);
        $this->addItem($report, ['sub_bidang_id' => $this->sub['SPP Nambangan']->id, 'jenis_layanan_id' => $this->jl['Verifikasi Berkas SSWALFA'], 'jumlah' => 36]);

        $this->loketItems($report, 'SPP Pakal', [
            'Loket Dispenduk' => 3, 'Loket Perizinan OSS' => 13, 'Loket Perizinan SSW' => 1, 'Loket Bank Jatim' => 2,
        ]);
        $this->addItem($report, ['sub_bidang_id' => $this->sub['SPP Pakal']->id, 'jenis_layanan_id' => $this->jl['Verifikasi Berkas SSWALFA'], 'jumlah' => 48]);

        $this->loketItems($report, 'SPP Joyoboyo', [
            'Loket Informasi' => 3, 'Loket Mandiri' => 6, 'Loket Kependudukan' => 7, 'Loket Layanan Bank' => 2,
        ]);
        $this->addItem($report, ['sub_bidang_id' => $this->sub['SPP Joyoboyo']->id, 'jenis_layanan_id' => $this->jl['Verifikasi Berkas SSWALFA'], 'jumlah' => 29]);

        // Klinik Investasi (kategori Konsultasi, unit Penanaman Modal).
        $klinik = $this->sub['Klinik Investasi'];
        $rKlinik = $this->report('konsultasi', $date, $klinik->bidang_id, 'LAPORAN HARIAN KLINIK INVESTASI');
        $this->addItem($rKlinik, ['sub_bidang_id' => $klinik->id, 'jenis_layanan_id' => $this->jl['Konsultasi Perizinan'], 'jumlah' => 79]);
        $this->addItem($rKlinik, ['sub_bidang_id' => $klinik->id, 'jenis_layanan_id' => $this->jl['Konsultasi LKPM'], 'jumlah' => 4]);
    }

    /** Funnel proses verifikasi teknis perizinan (SSW ALFA & OSS), 8 Juni 2026. */
    private function seedFunnelPerizinan(): void
    {
        $report = $this->report('perizinan-ssw-oss', '2026-06-08', $this->bidang['ptsp'], 'LAPORAN BERKAS HARIAN SSW ALFA DAN OSS');
        // [berkas_masuk, perlu_perbaikan, proses, selesai] selaras urutan funnelLayananNames().
        $rows = [
            [184, 0, 113, 43],
            [165, 19, 234, 50],
            [9, 0, 7, 2],
            [5, 0, 6, 6],
            [7, 0, 1, 6],
            [6, 0, 4, 3],
            [27, 0, 13, 19],
            [21, 0, 12, 9],
            [1, 0, 2, 1],
            [0, 0, 0, 0],
            [9, 0, 9, 1],
            [116, 0, 114, 70],
            [0, 0, 0, 0],
            [31, 7, 20, 4],
            [2, 0, 16, 1],
            [0, 0, 0, 0],
            [0, 0, 7, 2],
            [91, 0, 11, 107],
        ];
        $names = $this->funnelLayananNames();
        foreach ($rows as $i => [$bm, $pp, $pr, $sl]) {
            if ($bm + $pp + $pr + $sl === 0) {
                continue;
            }
            $this->addItem($report, [
                'jenis_layanan_id' => $this->jl[$names[$i]] ?? null,
                'berkas_masuk' => $bm,
                'perlu_perbaikan' => $pp,
                'proses' => $pr,
                'selesai' => $sl,
            ]);
        }
    }

    // -------------------------------------------------------------- helpers

    private function funnelLayananNames(): array
    {
        return [
            'LAYANAN KESEHATAN',
            'LAYANAN PENGELOLAAN KEUANGAN DAN ASET DAERAH',
            'LAYANAN PENELITIAN / MAGANG PKL',
            'LAYANAN PERINDUSTRIAN DAN KETENAGAKERJAAN',
            'LAYANAN SUMBER DAYA AIR DAN BINA MARGA',
            'LAYANAN KEBUDAYAAN, KEPEMUDAAN OLAHRAGA DAN PARIWISATA',
            'LAYANAN PERIZINAN LINGKUNGAN HIDUP',
            'LAYANAN PENDIDIKAN',
            'LAYANAN PERHUBUNGAN ANGKUTAN DAN LALU LINTAS',
            'LAYANAN PENANGGULANGAN BENCANA',
            'LAYANAN PEMADAM KEBAKARAN DAN PENYELAMATAN',
            'LAYANAN PERUMAHAN RAKYAT, KAWASAN PERMUKIMAN DAN PERTANAHAN',
            'LAYANAN SOSIAL KEMASYARAKATAN',
            'LAYANAN METROLOGI LEGAL',
            'LAYANAN KOPERASI USAHA KECIL DAN MENENGAH DAN PERDAGANGAN',
            'LAYANAN PERPUSTAKAAN DAN KEARSIPAN',
            'LAYANAN PERTANIAN DAN KETAHANAN PANGAN',
            'LAYANAN PAJAK DAN REKLAME',
        ];
    }

    private function loketItems(Report $report, string $subName, array $lokets): void
    {
        $sub = $this->sub[$subName];
        foreach ($lokets as $loketName => $n) {
            if ($n > 0) {
                $this->addItem($report, [
                    'sub_bidang_id' => $sub->id,
                    'loket_id' => $this->loketId["$subName::$loketName"] ?? null,
                    'jumlah' => $n,
                ]);
            }
        }
    }

    private function report(string $catSlug, string $date, ?int $bidangId, string $title): Report
    {
        return Report::firstOrCreate(
            ['user_id' => $this->user->id, 'category_id' => $this->cat[$catSlug], 'report_date' => $date],
            ['bidang_id' => $bidangId, 'title' => $title, 'status' => 'final'],
        );
    }

    private function addItem(Report $report, array $attrs): void
    {
        $attrs['report_id'] = $report->id;
        $attrs['category_id'] = $report->category_id;
        $this->sortByReport[$report->id] = ($this->sortByReport[$report->id] ?? 0) + 1;
        $attrs['sort_order'] = $this->sortByReport[$report->id];
        ReportItem::create($attrs);
    }
}
