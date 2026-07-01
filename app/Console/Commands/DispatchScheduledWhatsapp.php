<?php

namespace App\Console\Commands;

use App\Models\ScheduledMessage;
use App\Services\WhatsappService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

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

        if (! $wa->isWorking()) {
            $this->warn('WhatsApp belum WORKING — tunda '.$due->count().' pesan.');

            return self::SUCCESS;
        }

        foreach ($due as $m) {
            try {
                $wa->deliverScheduled($m);
                $m->last_sent_at = now();
                if ($m->schedule_type === 'once') {
                    $m->enabled = false; // sekali kirim → nonaktif
                }
                $m->save();
                $this->info("Terkirim pesan terjadwal #{$m->id}");
            } catch (\Throwable $e) {
                $this->error("Gagal pesan #{$m->id}: ".$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
