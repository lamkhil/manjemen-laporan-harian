<?php

namespace App\Console\Commands;

use App\Models\ScheduledMessage;
use App\Services\WhatsappService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Kirim pesan WhatsApp terjadwal yang jatuh tempo. Dijalankan tiap menit.
 * Evaluasi due dalam WIB (lihat ScheduledMessage::isDue).
 */
class DispatchScheduledWhatsapp extends Command
{
    protected $signature = 'whatsapp:dispatch-scheduled';

    protected $description = 'Kirim pesan WhatsApp terjadwal yang jatuh tempo';

    public function handle(WhatsappService $wa): int
    {
        if (! $wa->isConfigured()) {
            return self::SUCCESS;
        }

        $now = Carbon::now('Asia/Jakarta');
        $due = ScheduledMessage::where('enabled', true)->get()
            ->filter(fn (ScheduledMessage $m) => $m->isDue($now));

        if ($due->isEmpty()) {
            return self::SUCCESS;
        }

        // WAHA mati / sesi tak tertaut → slot DILEWATI, bukan ditunda.
        //
        // Dulu di sini cuma `return`: pesan tetap due, lalu terkirim MENUMPUK
        // begitu WAHA tertaut lagi. Terbukti 2026-07-30: sesi WAHA mati sejak
        // 28 Juli, dan saat ditautkan kembali pukul 14:56 pesan #13/#10/#15
        // (slot 06:00 / 06:12 / 07:05) mendarat semua sekaligus — ~8 jam telat.
        // Penyebabnya isDue(): untuk 'recurring' hanya dibatasi "slot hari ini",
        // untuk 'once' TIDAK dibatasi sama sekali (due selamanya sampai terkirim).
        //
        // Pesan terjadwal itu terikat waktu, jadi telat lebih buruk daripada
        // tidak terkirim. Klaim slotnya tanpa mengirim supaya tidak menyusul.
        if (! $wa->isWorking()) {
            $due->each(fn (ScheduledMessage $m) => $this->claimSlot($m));

            $ids = $due->pluck('id')->all();
            $this->warn('WhatsApp tidak siap — '.count($ids).' pesan DILEWATI (tidak menyusul nanti): #'.implode(', #', $ids));
            Log::warning('Pesan WhatsApp terjadwal dilewati: WAHA tidak siap.', ['ids' => $ids]);

            return self::SUCCESS;
        }

        foreach ($due as $m) {
            $this->claimSlot($m);

            try {
                $wa->deliverScheduled($m);
                $this->info("Terkirim pesan terjadwal #{$m->id}");
            } catch (\Throwable $e) {
                $this->error("Gagal pesan #{$m->id}: ".$e->getMessage());
            }
        }

        return self::SUCCESS;
    }

    /**
     * Tandai slot ini sudah dipakai (dipanggil SEBELUM kirim, dan juga saat
     * dilewati). Kalau pengiriman error/timeout SETELAH pesan sempat terkirim,
     * pesan TIDAK diulang tiap menit (anti-spam). Konsekuensinya disengaja:
     * kegagalan kirim tidak pernah di-retry otomatis.
     */
    private function claimSlot(ScheduledMessage $m): void
    {
        $m->last_sent_at = now();
        if ($m->schedule_type === 'once') {
            $m->enabled = false; // sekali kirim → nonaktif
        }
        $m->save();
    }
}
