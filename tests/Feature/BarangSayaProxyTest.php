<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Proksi "Barang Saya" → API Portal Sipeba (BarangSayaController).
 * Tanpa database: user tidak disimpan, Sipeba dipalsukan dengan Http::fake.
 */
class BarangSayaProxyTest extends TestCase
{
    private const URL = 'http://sipeba.test/api/portal';

    private const TOKEN = 'rahasia-portal-uji-1234567890-abcdefghijklmnop';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sipeba_portal' => ['url' => self::URL, 'token' => self::TOKEN]]);
        Http::preventStrayRequests();
    }

    private function actingAsPegawai(?string $nip = '197610052007011009', string $name = 'DWI HARIHADI S.A.P.'): User
    {
        $user = new User(['name' => $name, 'nip' => $nip, 'role' => 'user']);
        $user->id = 42;
        $user->setRelation('bidang', new Bidang(['name' => 'Sekretariat']));
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_forwards_bearer_token_and_portal_user_headers(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/my-items' => Http::response(['data' => [['id' => 25, 'name' => 'Printer Warna']]])]);

        $this->getJson('/api/barang/my-items')
            ->assertOk()
            ->assertJsonPath('data.data.0.name', 'Printer Warna');

        Http::assertSent(fn (ClientRequest $r) => $r->url() === self::URL.'/my-items'
            && $r->method() === 'GET'
            && $r->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && $r->hasHeader('Accept', 'application/json')
            && $r->hasHeader('X-Portal-User-Nip', '197610052007011009')
            && $r->hasHeader('X-Portal-User-Name', 'DWI%20HARIHADI%20S.A.P.')
            && $r->hasHeader('X-Portal-User-Unit', 'Sekretariat'));
    }

    public function test_search_forwards_only_known_query_params(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/items*' => Http::response(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 0]])]);

        $this->getJson('/api/barang/items?q=printer&location_id=3&unclaimed=1&page=2&evil=x')->assertOk();

        Http::assertSent(function (ClientRequest $r) {
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);

            return str_starts_with($r->url(), self::URL.'/items?')
                && $q === ['q' => 'printer', 'location_id' => '3', 'unclaimed' => '1', 'page' => '2'];
        });
    }

    public function test_claim_posts_json_body(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/items/25/claim' => Http::response(['data' => ['id' => 25, 'is_mine' => true]])]);

        $this->postJson('/api/barang/items/25/claim', ['room_id' => 12, 'note' => 'Dipakai di meja saya'])
            ->assertOk()
            ->assertJsonPath('data.data.is_mine', true);

        Http::assertSent(fn (ClientRequest $r) => $r->method() === 'POST'
            && $r->url() === self::URL.'/items/25/claim'
            && $r['room_id'] === 12
            && $r['note'] === 'Dipakai di meja saya');
    }

    public function test_maintenance_request_is_forwarded_as_multipart_with_photo(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/maintenance-requests' => Http::response(['data' => ['id' => 77]], 201)]);

        $this->post('/api/barang/maintenance-requests', [
            'item_id' => 25,
            'title' => 'Printer tidak menarik kertas',
            'reason' => 'Sudah dicoba ganti kertas tetapi tetap macet.',
            'priority' => 'medium',
            'photo' => UploadedFile::fake()->image('rusak.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.data.id', 77);

        Http::assertSent(function (ClientRequest $r) {
            $parts = collect($r->data())->keyBy('name');

            return $r->isMultipart()
                && $r->hasHeader('X-Portal-User-Nip', '197610052007011009')
                && $parts['priority']['contents'] === 'medium'
                && $parts['item_id']['contents'] === '25'
                && $parts->has('photo');
        });
    }

    public function test_returns_503_when_not_configured(): void
    {
        config(['services.sipeba_portal' => ['url' => null, 'token' => null]]);
        $this->actingAsPegawai();
        Http::fake();

        $this->getJson('/api/barang/summary')
            ->assertStatus(503)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'Sipeba'));

        Http::assertNothingSent();
    }

    public function test_returns_503_when_sipeba_unreachable(): void
    {
        $this->actingAsPegawai();
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->getJson('/api/barang/summary')->assertStatus(503);
    }

    public function test_upstream_401_becomes_503_so_user_is_not_logged_out(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/summary' => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->getJson('/api/barang/summary')->assertStatus(503);
    }

    public function test_returns_422_when_user_has_no_nip(): void
    {
        $this->actingAsPegawai(nip: null);
        Http::fake();

        $this->getJson('/api/barang/my-items')
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'NIP'));

        Http::assertNothingSent();
    }

    public function test_passes_through_upstream_422_and_403(): void
    {
        $this->actingAsPegawai();
        Http::fake([
            self::URL.'/maintenance-requests' => Http::response([
                'message' => 'Barang ini masih punya permintaan perbaikan yang belum selesai.',
                'errors' => ['item_id' => ['Barang ini masih punya permintaan perbaikan yang belum selesai.']],
            ], 422),
            self::URL.'/items/25/release' => Http::response(['message' => 'Barang ini bukan milik Anda.'], 403),
        ]);

        $this->postJson('/api/barang/maintenance-requests', [
            'item_id' => 25, 'title' => 'Rusak', 'reason' => 'Tidak menyala.', 'priority' => 'high',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Barang ini masih punya permintaan perbaikan yang belum selesai.')
            ->assertJsonPath('errors.item_id.0', 'Barang ini masih punya permintaan perbaikan yang belum selesai.');

        $this->postJson('/api/barang/items/25/release')
            ->assertForbidden()
            ->assertJsonPath('message', 'Barang ini bukan milik Anda.');
    }

    public function test_requires_login(): void
    {
        Http::fake();

        $this->getJson('/api/barang/summary')->assertUnauthorized();
        Http::assertNothingSent();
    }
}
