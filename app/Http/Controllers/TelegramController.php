<?php

namespace App\Http\Controllers;

use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Pengaturan laporan otomatis ke grup Telegram — admin only.
 *
 * Jadwalnya (jam + hari) berdiri sendiri, terpisah dari jadwal WhatsApp di
 * WhatsappController, sehingga kedua saluran bisa dikirim pada waktu berbeda.
 */
class TelegramController extends Controller
{
    public function __construct(private TelegramService $tg) {}

    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');
    }

    /** Ringkasan status & jadwal untuk halaman admin. */
    public function status(Request $request)
    {
        $this->guard($request);

        return response()->json([
            'configured' => $this->tg->isConfigured(),
            'ready' => $this->tg->isReadyForReports(),
            'chat_id' => $this->tg->reportChatId(),
            'report_time' => $this->tg->reportTime(),
            'report_days' => $this->tg->reportDays(),
        ]);
    }

    /** Simpan jadwal laporan otomatis: jam (HH:MM WIB) + hari (0=Min..6=Sab). */
    public function setReportSchedule(Request $request)
    {
        $this->guard($request);
        $data = $request->validate([
            'time' => ['required', 'date_format:H:i'],
            'days' => ['present', 'array'],
            'days.*' => ['integer', 'between:0,6'],
        ]);
        $this->tg->setReportSchedule($data['time'], $data['days']);

        return response()->json([
            'ok' => true,
            'report_time' => $this->tg->reportTime(),
            'report_days' => $this->tg->reportDays(),
        ]);
    }

    /** Kirim pesan uji ke chat tujuan. */
    public function sendTest(Request $request)
    {
        $this->guard($request);
        abort_unless($this->tg->isReadyForReports(), 422, 'Telegram belum siap (token atau chat tujuan kosong).');

        $this->tg->sendMessage(
            $this->tg->reportChatId(),
            "✅ Uji koneksi Telegram\nLaporan Harian DPMPTSP Surabaya siap dikirim ke chat ini."
        );

        return response()->json(['ok' => true]);
    }

    /** Pemicu manual kirim laporan ke Telegram (harian/mingguan). */
    public function sendReport(Request $request)
    {
        $this->guard($request);
        abort_unless($this->tg->isReadyForReports(), 422, 'Telegram belum siap (token atau chat tujuan kosong).');

        $data = $request->validate([
            'type' => ['required', 'in:daily,weekly'],
            'date' => ['nullable', 'date'],
            'week' => ['nullable', 'in:this,last'],
        ]);

        $args = ['--channel' => 'telegram'];
        if (($data['type'] ?? 'daily') === 'weekly') {
            $args['--weekly-only'] = true;
            $ref = now('Asia/Jakarta');
            if (($data['week'] ?? 'this') === 'last') {
                $args['--from'] = $ref->copy()->subWeek()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString();
                $args['--to'] = $ref->copy()->subWeek()->endOfWeek(\Carbon\Carbon::SUNDAY)->toDateString();
            } else {
                $args['--from'] = $ref->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString();
                $args['--to'] = $ref->toDateString();
            }
        } else {
            $args['--daily-only'] = true;
            $args['--date'] = $data['date'] ?? now('Asia/Jakarta')->toDateString();
        }

        Artisan::call('report:telegram', $args);

        return response()->json(['ok' => true, 'output' => trim(Artisan::output())]);
    }
}
