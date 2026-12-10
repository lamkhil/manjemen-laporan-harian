<?php

namespace Tests\Feature;

use App\Jobs\DeliverWebPush;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Laravel\Sanctum\Sanctum;
use Minishlink\WebPush\VAPID;
use Tests\TestCase;

/**
 * Lonceng notifikasi + webhook dari Sipeba. Butuh basis data: memakai
 * Postgres `laporan-testing` (host tidak punya driver SQLite).
 */
class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'rahasia-portal-uji-1234567890-abcdefghijklmnop';

    private const ENV = ['DB_CONNECTION' => 'pgsql', 'DB_DATABASE' => 'laporan-testing'];

    private array $saved = [];

    protected function setUp(): void
    {
        foreach (self::ENV as $k => $v) {
            $this->saved[$k] = getenv($k);
            putenv("{$k}={$v}");
            $_ENV[$k] = $_SERVER[$k] = $v;
        }
        parent::setUp();
        config(['services.sipeba_portal.token' => self::TOKEN, 'services.webpush.public_key' => null]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        foreach ($this->saved as $k => $v) {
            $v === false ? putenv($k) : putenv("{$k}={$v}");
            unset($_ENV[$k], $_SERVER[$k]);
            if ($v !== false) {
                $_ENV[$k] = $_SERVER[$k] = $v;
            }
        }
    }

    private function pegawai(string $nip = '199001012020011001'): User
    {
        return User::create(['name' => 'Siti Aminah', 'nip' => $nip, 'email' => $nip.'@x.id', 'password' => 'rahasia123', 'role' => 'user']);
    }

    private function kirim(array $payload, ?string $token = self::TOKEN)
    {
        return $this->postJson('/api/integrations/sipeba/notify', $payload, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    public function test_webhook_menolak_token_salah_dan_nip_tanpa_akun(): void
    {
        $this->pegawai();
        $body = ['nip' => '199001012020011001', 'category' => 'stock_request', 'title' => 'x', 'body' => 'y'];

        $this->kirim($body, null)->assertStatus(401);
        $this->kirim($body, 'salah-'.self::TOKEN)->assertStatus(401);
        $this->kirim(['nip' => '000'] + $body)->assertNotFound();

        config(['services.sipeba_portal.token' => null]);
        $this->kirim($body)->assertStatus(503);
    }

    public function test_webhook_mencatat_notifikasi_dengan_tautan_ke_halaman_laporan(): void
    {
        $u = $this->pegawai();

        $this->kirim(['nip' => ' 199001012020011001 ', 'category' => 'stock_request', 'title' => 'Barang siap diambil',
            'body' => 'Permintaan #7 disetujui.', 'target' => ['type' => 'stock_request', 'id' => 7]])
            ->assertCreated()->assertJsonPath('data.delivered', 1);
        $this->kirim(['nip' => '199001012020011001', 'category' => 'maintenance', 'title' => 'Perbaikan selesai',
            'body' => 'Laptop', 'target' => ['type' => 'item', 'id' => 42]])->assertCreated();

        $urls = $u->notifications()->get()->pluck('data.url')->sort()->values()->all();
        $this->assertSame(['/barang/42', '/minta-barang?tab=permintaan&permintaan=7'], $urls);
    }

    public function test_lonceng_ringkasan_baca_dan_baca_semua(): void
    {
        $u = $this->pegawai();
        foreach (['Satu', 'Dua'] as $t) {
            $this->kirim(['nip' => $u->nip, 'category' => 'system', 'title' => $t, 'body' => 'b']);
        }
        Sanctum::actingAs($u);

        $this->getJson('/api/notifikasi/summary')->assertOk()->assertJsonPath('data.unread', 2)->assertJsonPath('data.push_available', false);
        $id = $this->getJson('/api/notifikasi')->assertOk()->assertJsonCount(2, 'data.data')->json('data.data.0.id');
        $this->postJson("/api/notifikasi/{$id}/read")->assertOk()->assertJsonPath('data.unread', 1);
        $this->postJson('/api/notifikasi/read-all')->assertOk()->assertJsonPath('data.unread', 0);

        // Notifikasi orang lain tidak bisa disentuh.
        $lain = $this->pegawai('198001012005011001');
        $this->kirim(['nip' => $lain->nip, 'category' => 'system', 'title' => 'x', 'body' => 'y']);
        $this->postJson('/api/notifikasi/'.$lain->notifications()->first()->id.'/read')->assertNotFound();
    }

    public function test_langganan_push_dan_pengiriman_ke_perangkat(): void
    {
        $keys = VAPID::createVapidKeys();
        config(['services.webpush.public_key' => $keys['publicKey'], 'services.webpush.private_key' => $keys['privateKey']]);
        $u = $this->pegawai();
        Sanctum::actingAs($u);

        $sub = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'BP', 'auth' => 'au']];
        $this->postJson('/api/notifikasi/push', $sub)->assertCreated()->assertJsonPath('data.devices', 1);
        $this->postJson('/api/notifikasi/push', $sub)->assertCreated()->assertJsonPath('data.devices', 1);

        Bus::fake([DeliverWebPush::class]);
        $this->kirim(['nip' => $u->nip, 'category' => 'stock_request', 'title' => 'Barang siap diambil', 'body' => 'b'])->assertCreated();
        Bus::assertDispatched(DeliverWebPush::class, fn ($job) => $job->userId === $u->id && $job->payload['title'] === 'Barang siap diambil'
            && $job->payload['unread'] === 1);

        $this->deleteJson('/api/notifikasi/push', ['endpoint' => $sub['endpoint']])->assertNoContent();
        $this->assertSame(0, PushSubscription::count());
    }
}
