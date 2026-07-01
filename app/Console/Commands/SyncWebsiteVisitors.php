<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\JenisLayanan;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SubBidang;
use App\Models\User;
use App\Services\DpmptspSsoClient;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sinkronisasi pengunjung Website dari SSO DPMPTSP ke laporan harian
 * "Pengunjung Online MPP". Tiap tipe API dipetakan ke satu jenis layanan:
 *   PROFIL     -> WEB PROFIL
 *   VirtualMPP -> MPP Virtual
 * Pivot per tanggal: data harian di-upsert (tanggal yang sudah ada diperbarui,
 * bukan ganda), persis satu item per (tanggal, jenis layanan).
 */
class SyncWebsiteVisitors extends Command
{
    protected $signature = 'sync:website
        {--awal= : Tanggal awal YYYY-MM-DD (default: awal bulan berjalan)}
        {--akhir= : Tanggal akhir YYYY-MM-DD (default: hari ini)}';

    protected $description = 'Tarik data pengunjung Website dari SSO DPMPTSP dan perbarui laporan Pengunjung Online MPP';

    private const CATEGORY_SLUG = 'pengunjung-online-mpp';

    /** Pemetaan tipe API SSO -> nama jenis layanan tujuan. */
    private const CHANNELS = [
        'PROFIL' => 'WEB PROFIL',
        'VirtualMPP' => 'MPP Virtual',
    ];

    public function handle(DpmptspSsoClient $sso): int
    {
        if (! $sso->isConfigured()) {
            $this->error('Kredensial SSO DPMPTSP belum diisi (DPMPTSP_SSO_USERNAME/PASSWORD/PELAYANAN).');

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

        // Bernaung di unit Sekretariat / Umum & Kepegawaian, pembuat admin, petugas
        // MUHAMMAD LAMKHIL BASHOR (NIP 200107202025041006).
        $sub = SubBidang::where('name', 'Umum & Kepegawaian')->first();
        if (! $sub) {
            $this->error('Sub bidang "Umum & Kepegawaian" tidak ditemukan.');

            return self::FAILURE;
        }
        $bidangId = $sub->bidang_id;
        $petugasId = (User::where('nip', '200107202025041006')->first()
            ?? User::where('default_sub_bidang_id', $sub->id)->orderBy('id')->first()
            ?? $systemUser)->id;

        foreach (self::CHANNELS as $tipe => $jenisLayananName) {
            $jenisLayanan = JenisLayanan::where('category_id', $category->id)
                ->whereNull('parent_id')
                ->where('name', $jenisLayananName)
                ->first();
            if (! $jenisLayanan) {
                $this->error('Jenis layanan "'.$jenisLayananName.'" tidak ditemukan pada kategori Pengunjung Online MPP.');

                return self::FAILURE;
            }

            $this->info("Menarik data {$tipe} ({$jenisLayananName}) {$awal->toDateString()} s.d. {$akhir->toDateString()} ...");

            try {
                $rows = $sso->pengunjung($awal, $akhir, $tipe);
            } catch (Throwable $e) {
                $this->error("Gagal mengambil data {$tipe}: ".$e->getMessage());

                return self::FAILURE;
            }

            if (empty($rows)) {
                $this->warn("Tidak ada data {$tipe} pada rentang ini.");

                continue;
            }

            [$touched, $collapsed] = $this->upsertRows($rows, $category, $jenisLayanan, $systemUser, $bidangId, $sub->id, $petugasId);

            if ($collapsed > 0) {
                $this->warn("{$collapsed} item {$jenisLayananName} ganda dirapikan.");
            }
            $this->info("Selesai. {$touched} tanggal diperbarui untuk {$jenisLayananName}.");
        }

        return self::SUCCESS;
    }

    /**
     * Upsert baris harian ke satu jenis layanan, menjaga persis satu item per tanggal.
     *
     * @param  array<int,array{tanggal:string,jumlah:int}>  $rows
     * @return array{0:int,1:int} [touched, collapsed]
     */
    private function upsertRows(array $rows, Category $category, JenisLayanan $jenisLayanan, User $systemUser, ?int $bidangId, int $subBidangId, int $petugasId): array
    {
        $touched = 0;
        $collapsed = 0;
        DB::transaction(function () use ($rows, $category, $jenisLayanan, $systemUser, $bidangId, $subBidangId, $petugasId, &$touched, &$collapsed) {
            foreach ($rows as $row) {
                // Satu tanggal bisa punya beberapa laporan (tiap user buat sendiri).
                // Rekap menjumlahkan item per kategori lintas laporan, jadi jenis
                // layanan ini wajib persis satu item per tanggal agar tidak ganda.
                $reportIds = Report::where('category_id', $category->id)
                    ->whereDate('report_date', $row['tanggal'])
                    ->pluck('id');

                $items = $reportIds->isEmpty()
                    ? collect()
                    : ReportItem::where('jenis_layanan_id', $jenisLayanan->id)
                        ->whereIn('report_id', $reportIds)
                        ->orderBy('id')
                        ->get();

                // Laporan tujuan: kategori online-mpp, tanggal ini, UNIT SEKRETARIAT,
                // milik admin (di-reparent ke sini agar muncul di rekap unit yang benar).
                $target = Report::where('category_id', $category->id)
                    ->whereDate('report_date', $row['tanggal'])
                    ->where('bidang_id', $bidangId)
                    ->where('user_id', $systemUser->id)
                    ->first()
                    ?? Report::create([
                        'user_id' => $systemUser->id,
                        'bidang_id' => $bidangId,
                        'category_id' => $category->id,
                        'title' => 'REKAP PENGUNJUNG ONLINE MPP',
                        'report_date' => $row['tanggal'],
                        'status' => 'final',
                    ]);

                $patch = [
                    'report_id' => $target->id,
                    'category_id' => $category->id,
                    'jumlah' => (int) $row['jumlah'],
                    'sort_order' => $jenisLayanan->sort_order,
                    'sub_bidang_id' => $subBidangId,
                    'petugas_id' => $petugasId,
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
