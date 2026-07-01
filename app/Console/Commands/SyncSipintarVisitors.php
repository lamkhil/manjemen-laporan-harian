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
 * Sinkronisasi pengunjung SIPINTAR dari SSO DPMPTSP ke laporan harian
 * "Pengunjung Online MPP". Pivot per tanggal: data harian di-upsert ke baris
 * jenis layanan SIPINTAR (tanggal yang sudah ada akan diperbarui, bukan ganda).
 */
class SyncSipintarVisitors extends Command
{
    protected $signature = 'sync:sipintar
        {--awal= : Tanggal awal YYYY-MM-DD (default: awal bulan berjalan)}
        {--akhir= : Tanggal akhir YYYY-MM-DD (default: hari ini)}';

    protected $description = 'Tarik data pengunjung SIPINTAR dari SSO DPMPTSP dan perbarui laporan Pengunjung Online MPP';

    private const CATEGORY_SLUG = 'pengunjung-online-mpp';

    private const JENIS_LAYANAN_NAME = 'SIPINTAR';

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

        $jenisLayanan = JenisLayanan::where('category_id', $category->id)
            ->whereNull('parent_id')
            ->where('name', self::JENIS_LAYANAN_NAME)
            ->first();
        if (! $jenisLayanan) {
            $this->error('Jenis layanan "'.self::JENIS_LAYANAN_NAME.'" tidak ditemukan pada kategori Pengunjung Online MPP.');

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

        $this->info("Menarik data SIPINTAR {$awal->toDateString()} s.d. {$akhir->toDateString()} ...");

        try {
            $rows = $sso->sipintar($awal, $akhir);
        } catch (Throwable $e) {
            $this->error('Gagal mengambil data SIPINTAR: '.$e->getMessage());

            return self::FAILURE;
        }

        if (empty($rows)) {
            $this->warn('Tidak ada data SIPINTAR pada rentang ini.');

            return self::SUCCESS;
        }

        $touched = 0;
        $collapsed = 0;
        DB::transaction(function () use ($rows, $category, $jenisLayanan, $systemUser, $bidangId, $sub, $petugasId, &$touched, &$collapsed) {
            foreach ($rows as $row) {
                // Satu tanggal bisa punya beberapa laporan (tiap user buat sendiri).
                // Rekap menjumlahkan item per kategori lintas laporan, jadi SIPINTAR
                // wajib persis satu item per tanggal agar tidak terhitung ganda.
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

                // "Pakai data terbanyak": jangan turunkan nilai yang sudah ada
                // (mis. dari GA4). Ambil terbesar antara tersimpan vs SSO.
                $jumlah = $items->isNotEmpty()
                    ? max((int) $items->first()->jumlah, (int) $row['jumlah'])
                    : (int) $row['jumlah'];

                $patch = [
                    'report_id' => $target->id,
                    'category_id' => $category->id,
                    'jumlah' => $jumlah,
                    'sort_order' => $jenisLayanan->sort_order,
                    'sub_bidang_id' => $sub->id,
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

        if ($collapsed > 0) {
            $this->warn("{$collapsed} item SIPINTAR ganda dirapikan.");
        }

        $this->info("Selesai. {$touched} tanggal diperbarui untuk SIPINTAR.");

        return self::SUCCESS;
    }
}
