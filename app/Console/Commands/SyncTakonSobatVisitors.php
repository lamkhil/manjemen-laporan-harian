<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\JenisLayanan;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SubBidang;
use App\Models\User;
use App\Services\QontakService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sinkronisasi percakapan TAKON SOBAT dari Mekari Qontak ke laporan harian
 * "Pengunjung Online MPP". Sumber: jumlah room (percakapan) AKTIF per tanggal
 * pada channel wa_cloud (Takon Sobat), model "span" — tiap room dihitung pada
 * setiap hari sejak created_at s/d last_activity_at (resolved_at tak pernah diisi,
 * jadi last_activity_at jadi penanda akhir). Pivot per tanggal: di-upsert ke baris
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

        // TAKON SOBAT bernaung di sub bidang "Umum & Kepegawaian" (unit Sekretariat).
        // Pembuat laporan = akun admin (sistem); petugas pelayanan = DEVA (id 129).
        $sub = SubBidang::where('name', 'Umum & Kepegawaian')->first();
        if (! $sub) {
            $this->error('Sub bidang "Umum & Kepegawaian" tidak ditemukan.');

            return self::FAILURE;
        }
        $systemUser = User::where('role', 'admin')->orderBy('id')->first() ?? User::orderBy('id')->first();
        if (! $systemUser) {
            $this->error('Tidak ada user untuk dijadikan pembuat laporan otomatis.');

            return self::FAILURE;
        }
        $petugas = User::find(129)
            ?? User::where('default_sub_bidang_id', $sub->id)->orderBy('id')->first()
            ?? $systemUser;
        $petugasId = $petugas->id;
        $bidangId = $sub->bidang_id;

        $channel = (string) config('services.qontak.takon_channel', '');
        $channelLabel = $channel !== '' ? $channel : 'wa_cloud';
        $this->info("Menarik percakapan AKTIF TAKON SOBAT ({$channelLabel}) {$awal->toDateString()} s.d. {$akhir->toDateString()} ...");

        // Model "span": tiap room dihitung pada setiap hari created_at s/d
        // last_activity_at. $byDate berisi total + breakdown per layanan per tanggal.
        try {
            $byDate = $qontak->activeRoomsByDate($awal, $akhir, $channel !== '' ? $channel : 'wa_cloud');
        } catch (Throwable $e) {
            $this->error('Gagal mengambil data TAKON SOBAT: '.$e->getMessage());

            return self::FAILURE;
        }

        // Baris harian = jumlah percakapan aktif per tanggal dalam rentang.
        $rows = [];
        for ($date = $awal->copy()->startOfDay(); $date->lte($akhir); $date->addDay()) {
            $tgl = $date->toDateString();
            $rows[] = ['tanggal' => $tgl, 'jumlah' => (int) ($byDate[$tgl]['total'] ?? 0)];
        }

        $labels = $this->tagLabels();

        $touched = 0;
        $collapsed = 0;
        DB::transaction(function () use ($rows, $category, $jenisLayanan, $systemUser, $petugasId, $sub, $bidangId, $byDate, $labels, &$touched, &$collapsed) {
            foreach ($rows as $row) {
                // Rincian per layanan (tag terakhir tiap room) untuk notes. Kini tersedia
                // untuk seluruh rentang; bila tanggal tak ada datanya → null (jaga notes lama).
                $notes = isset($byDate[$row['tanggal']])
                    ? $this->buildNotes($byDate[$row['tanggal']], $labels)
                    : null;

                // Semua item TAKON utk tanggal ini (lintas SEMUA laporan kategori-6),
                // untuk di-reparent ke laporan Sekretariat + jaga 1 item/tanggal.
                $reportIds = Report::where('category_id', $category->id)
                    ->whereDate('report_date', $row['tanggal'])
                    ->pluck('id');
                $items = ReportItem::where('jenis_layanan_id', $jenisLayanan->id)
                    ->whereIn('report_id', $reportIds)
                    ->orderBy('id')
                    ->get();

                // Tanggal tanpa percakapan aktif & belum punya item → lewati, jangan
                // membuat laporan/baris kosong.
                if ($row['jumlah'] <= 0 && $items->isEmpty()) {
                    continue;
                }

                // Laporan tujuan: kategori online-mpp, tanggal ini, UNIT SEKRETARIAT.
                // TAKON harus bernaung di unit Sekretariat (bukan menempel ke laporan
                // PTSP) agar muncul di rekap per-unit yang benar.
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
                    'jumlah' => $row['jumlah'],
                    'sort_order' => $jenisLayanan->sort_order,
                    'sub_bidang_id' => $sub->id,
                    'petugas_id' => $petugasId,
                    // Isi jam (WIB) tiap create/update, bukan cuma tanggal.
                    'time' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
                ];
                if ($notes !== null) {
                    $patch['notes'] = $notes;
                }

                if ($items->isNotEmpty()) {
                    $items->first()->update($patch); // reparent ke laporan Sekretariat + perbarui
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
            $this->warn("{$collapsed} item TAKON SOBAT ganda dirapikan.");
        }

        $this->info("Selesai. {$touched} tanggal diperbarui untuk TAKON SOBAT.");

        return self::SUCCESS;
    }

    /**
     * Peta slug tag → label resmi dari DB attendance (tabel telegram_groups).
     * Gagal koneksi → array kosong (pakai fallback di labelFor()).
     *
     * @return array<string,string>
     */
    private function tagLabels(): array
    {
        try {
            return DB::connection('attendance')->table('telegram_groups')
                ->pluck('name', 'slug')->toArray();
        } catch (Throwable $e) {
            $this->warn('Label tag dari DB attendance tidak tersedia: '.$e->getMessage());

            return [];
        }
    }

    /** Label tampilan untuk sebuah slug tag (pakai map attendance, lalu fallback). */
    private function labelFor(string $slug, array $labels): string
    {
        if (isset($labels[$slug])) {
            return $labels[$slug];
        }
        if ($slug === 'ssw') {
            return 'SSW';
        }
        if ($slug === 'oss') {
            return 'OSS';
        }

        return ucwords(str_replace(['layanan-', '-'], ['', ' '], $slug));
    }

    /**
     * Susun teks notes dari rincian satu tanggal.
     *
     * @param  array{breakdown:array<string,int>,untagged:int,total:int}  $day
     * @param  array<string,string>  $labels
     */
    private function buildNotes(array $day, array $labels): string
    {
        // Room tanpa tag ("Tanpa Kategori") digabung ke SSW.
        $breakdown = $day['breakdown'];
        $untagged = (int) ($day['untagged'] ?? 0);
        if ($untagged > 0) {
            $breakdown['ssw'] = ($breakdown['ssw'] ?? 0) + $untagged;
        }
        arsort($breakdown);

        $lines = [];
        foreach ($breakdown as $slug => $count) {
            $lines[] = '- '.$this->labelFor($slug, $labels).': '.$count;
        }
        $total = $day['total'] ?? array_sum($breakdown);

        return "Rekap percakapan Takon Sobat (WhatsApp):\n".implode("\n", $lines)."\nTotal {$total} percakapan.";
    }
}
