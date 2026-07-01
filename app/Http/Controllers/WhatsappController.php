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
            'group_id' => $this->wa->targetGroupId(),
            'group_name' => $this->wa->targetGroupName(),
        ]);
    }

    public function start(Request $request)
    {
        $this->guard($request);

        $status = $this->wa->status()['status'] ?? 'STOPPED';
        if ($status === 'WORKING') {
            return response()->json(['ok' => true, 'status' => 'WORKING']);
        }
        // FAILED perlu stop+start agar QR baru muncul; STOPPED cukup start.
        $status === 'FAILED' ? $this->wa->restart() : $this->wa->start();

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
                $this->wa->restart();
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

    /** Simpan grup tujuan laporan. */
    public function setGroup(Request $request)
    {
        $this->guard($request);
        $data = $request->validate([
            'id' => ['required', 'string', 'max:120'],
            'name' => ['nullable', 'string', 'max:200'],
        ]);
        $this->wa->setTargetGroup($data['id'], $data['name'] ?? null);

        return response()->json([
            'ok' => true,
            'group_id' => $this->wa->targetGroupId(),
            'group_name' => $this->wa->targetGroupName(),
        ]);
    }

    /** Kirim pesan uji ke grup tujuan. */
    public function sendTest(Request $request)
    {
        $this->guard($request);
        $group = $this->wa->targetGroupId();
        abort_unless($group, 422, 'Grup tujuan belum dipilih.');

        $this->wa->sendMessage($group, "✅ Uji koneksi WhatsApp\nLaporan Harian DPMPTSP Surabaya siap dikirim ke grup ini.");

        return response()->json(['ok' => true]);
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
