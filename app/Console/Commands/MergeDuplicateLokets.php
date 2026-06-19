<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\Loket;
use Illuminate\Support\Facades\DB;

#[Signature('loket:merge-duplicates {--dry-run : Jalankan tanpa melakukan perubahan pada database}')]
#[Description('Command description')]
class MergeDuplicateLokets extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info(
            $dryRun
                ? 'MODE DRY RUN (tidak ada perubahan database)'
                : 'MODE EKSEKUSI'
        );

        $runner = function () use ($dryRun) {

            $duplicates = Loket::query()
                ->selectRaw('LOWER(TRIM(name)) as normalized_name')
                ->groupByRaw('LOWER(TRIM(name))')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('normalized_name');

            if ($duplicates->isEmpty()) {
                $this->info('Tidak ada loket duplikat.');
                return;
            }

            foreach ($duplicates as $name) {

                $lokets = Loket::query()
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                    ->orderBy('id')
                    ->get();

                $master = $lokets->first();

                $duplicateIds = $lokets
                    ->skip(1)
                    ->pluck('id')
                    ->values();

                if ($duplicateIds->isEmpty()) {
                    continue;
                }

                $this->newLine();
                $this->line("Nama   : {$master->name}");
                $this->info("Master : {$master->id}");
                $this->warn("Merge  : " . $duplicateIds->implode(', '));

                $reportItemsAffected = DB::table('report_items')
                    ->whereIn('loket_id', $duplicateIds)
                    ->count();

                $this->line(
                    "ReportItem dipindah : {$reportItemsAffected}"
                );

                if ($dryRun) {
                    continue;
                }

                DB::table('report_items')
                    ->whereIn('loket_id', $duplicateIds)
                    ->update([
                        'loket_id' => $master->id,
                    ]);

                foreach ($duplicateIds as $duplicateId) {

                    $subBidangIds = DB::table('loket_sub_bidang')
                        ->where('loket_id', $duplicateId)
                        ->pluck('sub_bidang_id');

                    foreach ($subBidangIds as $subBidangId) {

                        $exists = DB::table('loket_sub_bidang')
                            ->where('loket_id', $master->id)
                            ->where('sub_bidang_id', $subBidangId)
                            ->exists();

                        if (!$exists) {
                            DB::table('loket_sub_bidang')
                                ->insert([
                                    'loket_id' => $master->id,
                                    'sub_bidang_id' => $subBidangId,
                                ]);
                        }
                    }

                    DB::table('loket_sub_bidang')
                        ->where('loket_id', $duplicateId)
                        ->delete();
                }

                Loket::whereIn('id', $duplicateIds)->delete();

                $this->info('Selesai merge.');
            }
        };

        if ($dryRun) {
            $runner();
        } else {
            DB::transaction($runner);
        }

        $this->newLine();
        $this->info('Proses selesai.');

        return self::SUCCESS;
    }
}
