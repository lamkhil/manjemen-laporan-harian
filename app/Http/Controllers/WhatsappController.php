<?php

namespace App\Http\Controllers;

use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Manajemen WhatsApp (WAHA) dari dalam aplikasi: status sesi, scan QR, pilih
 * grup tujuan, kirim uji, dan pemicu kirim laporan. Admin-only.
 */
class WhatsappController extends Controller
{
    public function __construct(private WhatsappService $wa) {}

    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');
    }

    /** Ringkasan status untuk halaman admin. */
    public function status(Request $request)
    {
        $this->guard($request);

        if (! $this->wa->isConfigured()) {
            return response()->json([
                'configured' => false,
                'status' => 'UNCONFIGURED',
            ]);
        }

        try {
            $s = $this->wa->status();
        } catch (\Throwable $e) {
            return response()->json([
                'configured' => true,
                'status' => 'UNREACHABLE',
                'message' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'configured' => true,
            'status' => $s['status'] ?? 'UNKNOWN',
            'me' => $s['me'] ?? null,
            'report_groups' => $this->wa->reportGroups(),
            'report_time' => $this->wa->reportTime(),
            'report_days' => $this->wa->reportDays(),
        ]);
    }

    public function start(Request $request)
    {
        $this->guard($request);

        $status = $this->wa->status()['status'] ?? 'STOPPED';
        if ($status === 'WORKING') {
            return response()->json(['ok' => true, 'status' => 'WORKING']);
        }
        // FAILED menyimpan kredensial lama yang ditolak WhatsApp — stop+start
        // saja tidak pernah memunculkan QR, perlu relink (logout lalu start).
        $status === 'FAILED' ? $this->wa->relink() : $this->wa->start();

        return response()->json(['ok' => true]);
    }

    public function stop(Request $request)
    {
        $this->guard($request);
        $this->wa->stop();

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request)
    {
        $this->guard($request);
        $this->wa->logout();

        return response()->json(['ok' => true]);
    }

    /** QR PNG untuk di-scan (auto-start bila sesi belum jalan). */
    public function qr(Request $request)
    {
        $this->guard($request);

        try {
            $status = $this->wa->status()['status'] ?? 'STOPPED';
            if ($status === 'FAILED') {
                $this->wa->relink();
            } elseif ($status === 'STOPPED') {
                $this->wa->start();
            }
            $png = $this->wa->qrPng();
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        if (! $png) {
            return response()->json(['message' => 'QR belum tersedia (mungkin sudah tertaut).'], 409);
        }

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Daftar grup (butuh sesi WORKING). */
    public function groups(Request $request)
    {
        $this->guard($request);

        try {
            // Kembalikan array langsung; amplop response akan membungkus jadi data.
            return response()->json($this->wa->groups());
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Daftar kontak tersimpan (butuh sesi WORKING). */
    public function contacts(Request $request)
    {
        $this->guard($request);

        try {
            return response()->json($this->wa->contacts());
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Simpan daftar grup tujuan laporan (bisa banyak grup). */
    public function setGroup(Request $request)
    {
        $this->guard($request);
        $data = $request->validate([
            'groups' => ['present', 'array'],
            'groups.*.id' => ['required', 'string', 'max:120'],
            'groups.*.name' => ['nullable', 'string', 'max:200'],
        ]);
        $this->wa->setReportGroups($data['groups']);

        return response()->json([
            'ok' => true,
            'report_groups' => $this->wa->reportGroups(),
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
        $this->wa->setReportSchedule($data['time'], $data['days']);

        return response()->json([
            'ok' => true,
            'report_time' => $this->wa->reportTime(),
            'report_days' => $this->wa->reportDays(),
        ]);
    }

    /** Kirim pesan uji ke semua grup tujuan. */
    public function sendTest(Request $request)
    {
        $this->guard($request);
        $groups = $this->wa->reportGroupIds();
        abort_unless($groups !== [], 422, 'Grup tujuan belum dipilih.');

        foreach ($groups as $g) {
            $this->wa->sendMessage($g, "✅ Uji koneksi WhatsApp\nLaporan Harian DPMPTSP Surabaya siap dikirim ke grup ini.");
        }

        return response()->json(['ok' => true, 'count' => count($groups)]);
    }

    /** Pemicu manual kirim laporan ke WhatsApp (harian/mingguan). */
    public function sendReport(Request $request)
    {
        $this->guard($request);
        abort_unless($this->wa->isReadyForReports(), 422, 'WhatsApp belum siap (sesi tidak WORKING atau grup belum dipilih).');

        $data = $request->validate([
            'type' => ['required', 'in:daily,weekly'],
            'date' => ['nullable', 'date'],
            'week' => ['nullable', 'in:this,last'],
        ]);

        $args = ['--channel' => 'whatsapp'];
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
