<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Migrasi lampiran laporan (foto/berkas) dari disk lokal (storage/app/public)
 * ke object storage (S3/MinIO), mempertahankan path relatif agar cocok dengan
 * kolom report_item_photos.path. Idempoten & resumable: file yang sudah ada di
 * tujuan dilewati (kecuali --overwrite). File lokal TIDAK dihapus (cadangan).
 */
class MigrateLampiranToS3 extends Command
{
    protected $signature = 'lampiran:migrate
        {--disk=s3 : Disk tujuan}
        {--overwrite : Timpa file yang sudah ada di tujuan}';

    protected $description = 'Salin lampiran laporan dari lokal ke S3/MinIO (tidak menghapus file lokal)';

    public function handle(): int
    {
        $target = Storage::disk($this->option('disk'));
        $overwrite = (bool) $this->option('overwrite');
        $sourceRoot = storage_path('app/public');

        if (! is_dir($sourceRoot)) {
            $this->error("Folder sumber tidak ada: {$sourceRoot}");

            return self::FAILURE;
        }

        $files = File::allFiles($sourceRoot);
        $total = count($files);
        $this->info("Menyalin {$total} file dari {$sourceRoot} ke disk '{$this->option('disk')}' ...");

        $done = 0;
        $skipped = 0;
        $failed = 0;
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($files as $file) {
            $rel = str_replace('\\', '/', ltrim(substr($file->getPathname(), strlen($sourceRoot)), '/\\'));

            try {
                if (! $overwrite && $target->exists($rel)) {
                    $skipped++;
                    $bar->advance();

                    continue;
                }

                $stream = fopen($file->getPathname(), 'rb');
                $target->writeStream($rel, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $done++;
            } catch (Throwable $e) {
                $failed++;
                $this->newLine();
                $this->warn("Gagal: {$rel} — {$e->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai. Disalin: {$done}, dilewati (sudah ada): {$skipped}, gagal: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
