<?php

namespace App\Http\Controllers;

use App\Models\ScheduledMessage;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * CRUD pesan WhatsApp terjadwal (sekali/berulang, opsional gambar) + kirim uji.
 * Admin-only. Waktu input diperlakukan sebagai WIB.
 */
class WhatsappMessageController extends Controller
{
    public function __construct(private WhatsappService $wa) {}

    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');
    }

    public function index(Request $request)
    {
        $this->guard($request);

        $items = ScheduledMessage::orderByDesc('id')->get()->map(fn ($m) => $this->present($m));

        return response()->json($items);
    }

    public function store(Request $request)
    {
        $this->guard($request);
        $data = $this->validateData($request);

        $m = new ScheduledMessage;
        $this->fill($m, $data, $request);
        $m->save();

        return response()->json($this->present($m), 201);
    }

    public function update(Request $request, ScheduledMessage $message)
    {
        $this->guard($request);
        $data = $this->validateData($request);

        $this->fill($message, $data, $request);
        $message->save();

        return response()->json($this->present($message));
    }

    public function destroy(Request $request, ScheduledMessage $message)
    {
        $this->guard($request);
        if ($message->image_path) {
            Storage::disk('local')->delete($message->image_path);
        }
        $message->delete();

        return response()->json(['ok' => true]);
    }

    public function toggle(Request $request, ScheduledMessage $message)
    {
        $this->guard($request);
        $message->enabled = ! $message->enabled;
        $message->save();

        return response()->json($this->present($message));
    }

    /** Kirim segera (uji) tanpa mengubah jadwal. */
    public function sendNow(Request $request, ScheduledMessage $message)
    {
        $this->guard($request);
        abort_unless($this->wa->isWorking(), 422, 'WhatsApp belum terhubung (WORKING).');

        try {
            $this->wa->deliverScheduled($message);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'text' => ['nullable', 'string', 'max:4000'],
            'target_group_id' => ['nullable', 'string', 'max:120'],
            'target_group_name' => ['nullable', 'string', 'max:200'],
            'schedule_type' => ['required', 'in:once,recurring'],
            'run_at' => ['nullable', 'date'],           // WIB "YYYY-MM-DD HH:MM"
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'between:0,6'],
            'time' => ['nullable', 'date_format:H:i'],
            'enabled' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'], // 5MB
            'remove_image' => ['nullable', 'boolean'],
        ]);
    }

    private function fill(ScheduledMessage $m, array $data, Request $request): void
    {
        $m->title = $data['title'] ?? null;
        $m->text = $data['text'] ?? null;
        $m->target_group_id = $data['target_group_id'] ?? null;
        $m->target_group_name = $data['target_group_name'] ?? null;
        $m->schedule_type = $data['schedule_type'];
        $m->enabled = $request->boolean('enabled', $m->enabled ?? true);

        if ($data['schedule_type'] === 'once') {
            // Input WIB → simpan sebagai instant UTC.
            $m->run_at = ! empty($data['run_at'])
                ? Carbon::parse($data['run_at'], 'Asia/Jakarta')->utc()
                : null;
            $m->days = null;
            $m->time = null;
            // Reset agar pesan 'once' baru bisa terkirim lagi.
            $m->last_sent_at = null;
        } else {
            $m->days = array_values(array_unique(array_map('intval', $data['days'] ?? [])));
            $m->time = $data['time'] ?? null;
            $m->run_at = null;
            // Mulai dari kejadian BERIKUTNYA: klaim "sudah lewat" untuk slot yang
            // sudah berlalu saat disimpan → tidak langsung terkirim di menit ini.
            // (Slot masa depan hari ini tetap terkirim karena last_sent_at < slot.)
            $m->last_sent_at = now();
        }

        // Gambar (opsional).
        if ($request->boolean('remove_image') && $m->image_path) {
            Storage::disk('local')->delete($m->image_path);
            $m->image_path = null;
            $m->image_mime = null;
        }
        if ($request->hasFile('image')) {
            if ($m->image_path) {
                Storage::disk('local')->delete($m->image_path);
            }
            $file = $request->file('image');
            $m->image_path = $file->store('whatsapp', 'local');
            $m->image_mime = $file->getMimeType() ?: 'image/jpeg';
        }
    }

    private function present(ScheduledMessage $m): array
    {
        return [
            'id' => $m->id,
            'title' => $m->title,
            'text' => $m->text,
            'has_image' => (bool) $m->image_path,
            'image_url' => $m->image_path ? route('whatsapp.message.image', $m->id) : null,
            'target_group_id' => $m->target_group_id,
            'target_group_name' => $m->target_group_name,
            'schedule_type' => $m->schedule_type,
            'run_at' => $m->run_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'days' => $m->days ?? [],
            'time' => $m->time,
            'enabled' => (bool) $m->enabled,
            'schedule_label' => $m->schedule_label,
            'last_sent_at' => $m->last_sent_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
        ];
    }

    /** Pratinjau gambar pesan (admin). */
    public function image(Request $request, ScheduledMessage $message)
    {
        $this->guard($request);
        abort_unless($message->image_path && Storage::disk('local')->exists($message->image_path), 404);

        return response(Storage::disk('local')->get($message->image_path), 200, [
            'Content-Type' => $message->image_mime ?: 'image/jpeg',
            'Cache-Control' => 'no-store',
        ]);
    }
}
