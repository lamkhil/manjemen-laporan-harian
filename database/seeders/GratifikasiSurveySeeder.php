<?php

namespace Database\Seeders;

use App\Models\GratifikasiSurvey;
use App\Models\SubBidang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi atestasi mingguan "Tidak ada gratifikasi" untuk seluruh pegawai
 * (non-admin — admin dikecualikan dari proses survei) sejak awal tahun
 * berjalan hingga pekan ini. Satu record per pegawai per pekan
 * (period_week = Senin awal pekan). Idempotent: pasangan yang sudah ada dilewati.
 */
class GratifikasiSurveySeeder extends Seeder
{
    public function run(): void
    {
        $startOfYear = Carbon::now()->startOfYear()->toDateString(); // mis. 2026-01-01
        $start = Carbon::now()->startOfYear()->startOfWeek(Carbon::MONDAY);
        $current = Carbon::now()->startOfWeek(Carbon::MONDAY);

        // Daftar Senin awal pekan dari awal tahun s.d. pekan berjalan.
        $weeks = [];
        for ($d = $start->copy(); $d->lte($current); $d->addWeek()) {
            $weeks[] = $d->toDateString();
        }

        $users = User::query()
            ->where('role', '!=', 'admin')
            ->get(['id', 'bidang_id', 'default_sub_bidang_id']);

        $subToBidang = SubBidang::pluck('bidang_id', 'id'); // id => bidang_id

        // Pasangan (user_id, period_week) yang sudah ada → agar idempotent.
        $existing = [];
        GratifikasiSurvey::query()
            ->select('user_id', 'period_week')
            ->whereIn('period_week', $weeks)
            ->get()
            ->each(function ($r) use (&$existing) {
                $pw = $r->period_week instanceof Carbon
                    ? $r->period_week->toDateString()
                    : substr((string) $r->period_week, 0, 10);
                $existing[$r->user_id.'|'.$pw] = true;
            });

        $now = Carbon::now()->toDateTimeString();
        $rows = [];
        $created = 0;

        foreach ($users as $u) {
            $subId = $u->default_sub_bidang_id;
            $bidangId = $u->bidang_id ?: ($subId ? ($subToBidang[$subId] ?? null) : null);

            foreach ($weeks as $week) {
                if (isset($existing[$u->id.'|'.$week])) {
                    continue;
                }

                // Tanggal pengisian tidak boleh sebelum 1 Januari (pekan pertama bisa mulai Desember).
                $surveyDate = $week < $startOfYear ? $startOfYear : $week;

                $rows[] = [
                    'user_id' => $u->id,
                    'bidang_id' => $bidangId,
                    'sub_bidang_id' => $subId,
                    'ada_gratifikasi' => false,
                    'survey_date' => $surveyDate,
                    'period_week' => $week,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $created++;

                if (count($rows) >= 500) {
                    DB::table('gratifikasi_surveys')->insert($rows);
                    $rows = [];
                }
            }
        }

        if ($rows) {
            DB::table('gratifikasi_surveys')->insert($rows);
        }

        $this->command?->info(
            "Gratifikasi seeder: {$created} atestasi 'Tidak ada' dibuat "
            .'('.$users->count().' pegawai × '.count($weeks).' pekan).'
        );
    }
}
