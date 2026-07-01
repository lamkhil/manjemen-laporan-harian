<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\JenisLayanan;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SubBidang;
use App\Models\User;
use App\Services\GoogleAnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sinkronisasi statistik pengunjung website dari Google Analytics 4 (GA4) ke
 * laporan harian "Pengunjung Online MPP". Tiap property GA4 dipetakan ke satu
 * jenis layanan (lihat config services.ga.properties). Pivot per tanggal:
 * di-upsert (persis satu item per tanggal per jenis layanan, tidak ganda).
 *
 * mode 'set' = timpa nilai (sumber tunggal, mis. KALKULATOR INVESTASI/PETA POTENSI).
 * mode 'max' = ambil terbesar antara nilai tersimpan vs GA (dipakai bila jenis
 *              layanan juga diisi sumber lain, mis. SIPINTAR dari SSO → "pakai
 *              data terbanyak").
 */
class SyncGoogleAnalytics extends Command
{
    protected $signature = 'sync:ga
        {--awal= : Tanggal awal YYYY-MM-DD (default: awal bulan berjalan)}
        {--akhir= : Tanggal akhir YYYY-MM-DD (default: hari ini)}
        {--property= : Batasi ke satu Property ID saja}';

    protected $description = 'Tarik statistik pengunjung website dari GA4 dan perbarui laporan Pengunjung Online MPP';

    private const CATEGORY_SLUG = 'pengunjung-online-mpp';

    public function handle(GoogleAnalyticsService $ga): int
    {
        if (! $ga->isConfigured()) {
            $this->error('Kredensial GA belum ada (services.ga.credentials).');

            return self::FAILURE;
        }

        $awal = $this->option('awal') ? Carbon::parse($this->option('awal')) : Carbon::now()->startOfMonth();
        $akhir = $this->option('akhir') ? Carbon::parse($this->option('akhir')) : Carbon::today();
        if ($awal->gt($akhir)) {
            [$awal, $akhir] = [$akhir, $awal];
        }

        $category = Category::where('slug', self::CATEGORY_SLUG)->first();
        if (! $category) {
            $this->error('Kategori "'.self::CATEGORY_SLUG.'" tidak ditemukan.');

            return self::FAILURE;
        }

        $systemUser = User::where('role', 'admin')->orderBy('id')->first() ?? User::orderBy('id')->first();
        if (! $systemUser) {
            $this->error('Tidak ada user untuk dijadikan pemilik laporan otomatis.');

            return self::FAILURE;
        }

        // Semua sync ini bernaung di unit Sekretariat / Umum & Kepegawaian, pembuat
        // admin, petugas MUHAMMAD LAMKHIL BASHOR (NIP 200107202025041006).
        $sub = SubBidang::where('name', 'Umum & Kepegawaian')->first();
        if (! $sub) {
            $this->error('Sub bidang "Umum & Kepegawaian" tidak ditemukan.');

            return self::FAILURE;
        }
        $bidangId = $sub->bidang_id;
        $petugas = User::where('nip', '200107202025041006')->first()
            ?? User::where('default_sub_bidang_id', $sub->id)->orderBy('id')->first()
            ?? $systemUser;

        $metric = (string) config('services.ga.metric', 'totalUsers');
        $properties = (array) config('services.ga.properties', []);
        $only = $this->option('property');

        foreach ($properties as $p) {
            $propertyId = (string) ($p['property_id'] ?? '');
            if ($propertyId === '' || ($only && $propertyId !== $only)) {
                continue;
            }
            $jenisLayananName = (string) ($p['jenis_layanan'] ?? '');
            $mode = ($p['mode'] ?? 'set') === 'max' ? 'max' : 'set';

            $jenisLayanan = JenisLayanan::where('category_id', $category->id)
                ->whereNull('parent_id')
                ->where('name', $jenisLayananName)
                ->first();
            if (! $jenisLayanan) {
                $this->error("Jenis layanan \"{$jenisLayananName}\" tidak ditemukan pada kategori Pengunjung Online MPP.");

                continue;
            }

            $this->info("Menarik GA4 {$propertyId} ({$jenisLayananName}, {$metric}, mode={$mode}) {$awal->toDateString()} s.d. {$akhir->toDateString()} ...");

            try {
                $rows = $ga->report($propertyId, $awal, $akhir, $metric, $p['host'] ?? null);
            } catch (Throwable $e) {
                $this->error("Gagal mengambil GA4 {$propertyId}: ".$e->getMessage());

                continue;
            }

            if (empty($rows)) {
                $this->warn("Tidak ada data GA4 {$propertyId} pada rentang ini.");

                continue;
            }

            [$touched, $collapsed] = $this->upsertRows($rows, $category, $jenisLayanan, $systemUser, $bidangId, $sub->id, $petugas->id, $mode);

            if ($collapsed > 0) {
                $this->warn("{$collapsed} item {$jenisLayananName} ganda dirapikan.");
            }
            $this->info("Selesai {$jenisLayananName}. {$touched} tanggal diperbarui.");
        }

        return self::SUCCESS;
    }

    /**
     * Upsert nilai harian ke jenis layanan: satu item per (tanggal, jenis layanan).
     *
     * @param  array<string,int>  $rows  [Y-m-d => jumlah]
     * @return array{0:int,1:int} [touched, collapsed]
     */
    private function upsertRows(array $rows, Category $category, JenisLayanan $jenisLayanan, User $systemUser, ?int $bidangId, int $subBidangId, int $petugasId, string $mode): array
    {
        $touched = 0;
        $collapsed = 0;

        DB::transaction(function () use ($rows, $category, $jenisLayanan, $systemUser, $bidangId, $subBidangId, $petugasId, $mode, &$touched, &$collapsed) {
            foreach ($rows as $tanggal => $nilai) {
                $nilai = (int) $nilai;

                // Semua item jenis layanan ini utk tanggal ini, lintas semua laporan
                // kategori (jaga satu item/tanggal + bandingkan nilai untuk mode max).
                $reportIds = Report::where('category_id', $category->id)
                    ->whereDate('report_date', $tanggal)
                    ->pluck('id');
                $items = $reportIds->isEmpty()
                    ? collect()
                    : ReportItem::where('jenis_layanan_id', $jenisLayanan->id)
                        ->whereIn('report_id', $reportIds)
                        ->orderBy('id')
                        ->get();

                // mode max: jangan turunkan nilai yang sudah ada (mis. dari SSO).
                $jumlah = $nilai;
                if ($mode === 'max' && $items->isNotEmpty()) {
                    $jumlah = max((int) $items->first()->jumlah, $nilai);
                }

                $target = Report::where('category_id', $category->id)
                    ->whereDate('report_date', $tanggal)
                    ->where('bidang_id', $bidangId)
                    ->where('user_id', $systemUser->id)
                    ->first()
                    ?? Report::create([
                        'user_id' => $systemUser->id,
                        'bidang_id' => $bidangId,
                        'category_id' => $category->id,
                        'title' => 'REKAP PENGUNJUNG ONLINE MPP',
                        'report_date' => $tanggal,
                        'status' => 'final',
                    ]);

                $patch = [
                    'report_id' => $target->id,
                    'category_id' => $category->id,
                    'jumlah' => $jumlah,
                    'sort_order' => $jenisLayanan->sort_order,
                    'sub_bidang_id' => $subBidangId,
                    'petugas_id' => $petugasId,
                    // Isi jam (WIB) tiap create/update, bukan cuma tanggal.
                    'time' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
                ];

                if ($items->isNotEmpty()) {
                    $items->first()->update($patch);
                    $extra = $items->slice(1);
                    if ($extra->isNotEmpty()) {
                        ReportItem::whereIn('id', $extra->pluck('id'))->delete();
                        $collapsed += $extra->count();
                    }
                } else {
                    ReportItem::create(array_merge($patch, ['jenis_layanan_id' => $jenisLayanan->id]));
                }
                $touched++;
            }
        });

        return [$touched, $collapsed];
    }
}
