<?php

namespace App\Console\Commands;

use App\Models\Bidang;
use App\Models\Category;
use App\Models\JenisLayanan;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\User;
use App\Services\QontakService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sinkronisasi percakapan TAKON SOBAT dari Mekari Qontak ke laporan harian
 * "Pengunjung Online MPP". Sumber: jumlah room (percakapan) baru per tanggal
 * pada channel wa_cloud (Takon Sobat). Pivot per tanggal: di-upsert ke baris
 * jenis layanan TAKON SOBAT (persis satu item per tanggal, tidak ganda).
 */
class SyncTakonSobatVisitors extends Command
{
    protected $signature = 'sync:takon
        {--awal= : Tanggal awal YYYY-MM-DD (default: awal bulan berjalan)}
        {--akhir= : Tanggal akhir YYYY-MM-DD (default: hari ini)}';

    protected $description = 'Tarik jumlah percakapan TAKON SOBAT dari Mekari Qontak dan perbarui laporan Pengunjung Online MPP';

    private const CATEGORY_SLUG = 'pengunjung-online-mpp';

    private const JENIS_LAYANAN_NAME = 'TAKON SOBAT';

    public function handle(QontakService $qontak): int
    {
        if (! $qontak->isConfigured()) {
            $this->error('Token Qontak belum diisi (QONTAK_API_TOKEN).');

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
        $bidangId = Bidang::where('slug', 'ptsp')->value('id');

        $channel = (string) config('services.qontak.takon_channel', '');
        $channelLabel = $channel !== '' ? $channel : 'semua channel';
        $this->info("Menarik percakapan TAKON SOBAT ({$channelLabel}) {$awal->toDateString()} s.d. {$akhir->toDateString()} ...");

        try {
            $rows = $qontak->dailyNewRooms($awal, $akhir, $channel);
        } catch (Throwable $e) {
            $this->error('Gagal mengambil data TAKON SOBAT: '.$e->getMessage());

            return self::FAILURE;
        }

        if (empty($rows)) {
            $this->warn('Tidak ada data TAKON SOBAT pada rentang ini.');

            return self::SUCCESS;
        }

        $touched = 0;
        $collapsed = 0;
        DB::transaction(function () use ($rows, $category, $jenisLayanan, $systemUser, $bidangId, &$touched, &$collapsed) {
            foreach ($rows as $row) {
                // Satu tanggal bisa punya beberapa laporan (tiap user buat sendiri).
                // Rekap menjumlahkan item per kategori lintas laporan, jadi TAKON SOBAT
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

                if ($items->isNotEmpty()) {
                    $keep = $items->first();
                    $keep->update([
                        'category_id' => $category->id,
                        'jumlah' => $row['jumlah'],
                        'sort_order' => $jenisLayanan->sort_order,
                    ]);
                    $extra = $items->slice(1);
                    if ($extra->isNotEmpty()) {
                        ReportItem::whereIn('id', $extra->pluck('id'))->delete();
                        $collapsed += $extra->count();
                    }
                    $touched++;

                    continue;
                }

                $report = $reportIds->isNotEmpty()
                    ? Report::find($reportIds->first())
                    : Report::create([
                        'user_id' => $systemUser->id,
                        'bidang_id' => $bidangId,
                        'category_id' => $category->id,
                        'title' => 'REKAP PENGUNJUNG ONLINE MPP',
                        'report_date' => $row['tanggal'],
                        'status' => 'final',
                    ]);

                ReportItem::create([
                    'report_id' => $report->id,
                    'jenis_layanan_id' => $jenisLayanan->id,
                    'category_id' => $category->id,
                    'jumlah' => $row['jumlah'],
                    'sort_order' => $jenisLayanan->sort_order,
                ]);
                $touched++;
            }
        });

        if ($collapsed > 0) {
            $this->warn("{$collapsed} item TAKON SOBAT ganda dirapikan.");
        }

        $this->info("Selesai. {$touched} tanggal diperbarui untuk TAKON SOBAT.");

        return self::SUCCESS;
    }
}
