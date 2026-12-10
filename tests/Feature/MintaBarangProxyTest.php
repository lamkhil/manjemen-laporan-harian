<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Proksi "Minta Barang" → API Portal Sipeba (MintaBarangController).
 * Tanpa database: user tidak disimpan, Sipeba dipalsukan dengan Http::fake.
 */
class MintaBarangProxyTest extends TestCase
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

    private function stockRequest(array $overrides = []): array
    {
        return array_merge([
            'id' => 12,
            'status' => ['value' => 'pending', 'label' => 'Menunggu', 'color' => 'warning'],
            'purpose' => 'Kebutuhan loket',
            'response_note' => null,
            'handled_by' => null,
            'bast_number' => null,
            'lines' => [['item' => ['id' => 3, 'name' => 'Kertas HVS A4 70gr', 'unit' => 'rim'], 'qty' => 4, 'qty_approved' => null, 'notes' => null]],
            'can_cancel' => true,
        ], $overrides);
    }

    public function test_categories_forward_token_and_portal_user_headers(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/stock/categories' => Http::response(['data' => [['id' => 1, 'name' => 'ATK']]])]);

        $this->getJson('/api/minta-barang/categories')
            ->assertOk()
            ->assertJsonPath('data.data.0.name', 'ATK');

        Http::assertSent(fn (ClientRequest $r) => $r->url() === self::URL.'/stock/categories'
            && $r->method() === 'GET'
            && $r->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && $r->hasHeader('X-Portal-User-Nip', '197610052007011009')
            && $r->hasHeader('X-Portal-User-Name', 'DWI%20HARIHADI%20S.A.P.')
            && $r->hasHeader('X-Portal-User-Unit', 'Sekretariat'));
    }

    public function test_items_forward_only_known_query_params(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/stock/items*' => Http::response([
            'data' => [['id' => 3, 'name' => 'Kertas HVS A4 70gr', 'unit' => 'rim', 'stock' => 42, 'available' => true]],
            'meta' => ['current_page' => 2, 'last_page' => 3, 'total' => 61],
        ])]);

        $this->getJson('/api/minta-barang/items?q=kertas&category_id=1&available=1&page=2&evil=x')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 61);

        Http::assertSent(function (ClientRequest $r) {
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);

            return str_starts_with($r->url(), self::URL.'/stock/items?')
                && $q === ['q' => 'kertas', 'category_id' => '1', 'available' => '1', 'page' => '2'];
        });
    }

    public function test_items_without_available_filter_does_not_send_it(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/stock/items*' => Http::response(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 0]])]);

        $this->getJson('/api/minta-barang/items?available=0')->assertOk();

        Http::assertSent(fn (ClientRequest $r) => $r->url() === self::URL.'/stock/items');
    }

    public function test_list_and_show_requests(): void
    {
        $this->actingAsPegawai();
        Http::fake([
            self::URL.'/stock-requests' => Http::response(['data' => [$this->stockRequest()]]),
            self::URL.'/stock-requests/12' => Http::response(['data' => $this->stockRequest(['handled_by' => 'Dwi'])]),
            self::URL.'/stock-requests/99' => Http::response(['message' => 'Not found.'], 404),
        ]);

        $this->getJson('/api/minta-barang/requests')->assertOk()->assertJsonPath('data.data.0.id', 12);
        $this->getJson('/api/minta-barang/requests/12')->assertOk()->assertJsonPath('data.data.handled_by', 'Dwi');
        $this->getJson('/api/minta-barang/requests/99')->assertNotFound();
    }

    public function test_store_posts_clean_json_body(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/stock-requests' => Http::response(['data' => $this->stockRequest()], 201)]);

        $this->postJson('/api/minta-barang/requests', [
            'purpose' => '  Kebutuhan loket  ',
            'lines' => [
                ['stock_item_id' => 3, 'qty' => 4],
                ['stock_item_id' => '7', 'qty' => '2', 'notes' => 'Warna biru'],
            ],
            'evil' => 'x',
        ])
            ->assertCreated()
            ->assertJsonPath('data.data.id', 12);

        Http::assertSent(fn (ClientRequest $r) => $r->method() === 'POST'
            && $r->url() === self::URL.'/stock-requests'
            && $r->isJson()
            && $r->data() === [
                'lines' => [
                    ['stock_item_id' => 3, 'qty' => 4],
                    ['stock_item_id' => 7, 'qty' => 2, 'notes' => 'Warna biru'],
                ],
                'purpose' => 'Kebutuhan loket',
            ]);
    }

    public function test_store_validates_locally_before_calling_sipeba(): void
    {
        $this->actingAsPegawai();
        Http::fake();

        $this->postJson('/api/minta-barang/requests', ['lines' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lines']);

        $this->postJson('/api/minta-barang/requests', ['lines' => [['stock_item_id' => 3, 'qty' => 0]]])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lines.0.qty']);

        Http::assertNothingSent();
    }

    public function test_passes_through_upstream_422_and_409(): void
    {
        $this->actingAsPegawai();
        Http::fake([
            self::URL.'/stock-requests' => Http::response([
                'message' => 'Barang "Tinta" sudah tidak aktif.',
                'errors' => ['lines' => ['Barang "Tinta" sudah tidak aktif.']],
            ], 422),
            self::URL.'/stock-requests/12/cancel' => Http::response(['message' => 'Permintaan sudah diproses, tidak bisa dibatalkan.'], 409),
        ]);

        $this->postJson('/api/minta-barang/requests', ['lines' => [['stock_item_id' => 5, 'qty' => 1]]])
            ->assertStatus(422)
            ->assertJsonPath('errors.lines.0', 'Barang "Tinta" sudah tidak aktif.');

        $this->postJson('/api/minta-barang/requests/12/cancel')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Permintaan sudah diproses, tidak bisa dibatalkan.');
    }

    public function test_cancel_posts_to_sipeba(): void
    {
        $this->actingAsPegawai();
        Http::fake([self::URL.'/stock-requests/12/cancel' => Http::response(['data' => $this->stockRequest([
            'status' => ['value' => 'cancelled', 'label' => 'Dibatalkan', 'color' => 'gray'],
            'can_cancel' => false,
        ])])]);

        $this->postJson('/api/minta-barang/requests/12/cancel')
            ->assertOk()
            ->assertJsonPath('data.data.status.value', 'cancelled');

        Http::assertSent(fn (ClientRequest $r) => $r->method() === 'POST' && $r->url() === self::URL.'/stock-requests/12/cancel');
    }

    public function test_unreachable_or_401_becomes_503(): void
    {
        $this->actingAsPegawai();
        Http::fake([
            self::URL.'/stock-requests' => Http::response(['message' => 'Unauthenticated.'], 401),
            self::URL.'/stock/categories' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $this->getJson('/api/minta-barang/requests')->assertStatus(503)->assertJsonPath('message', fn ($m) => str_contains($m, 'Sipeba'));
        $this->getJson('/api/minta-barang/categories')->assertStatus(503);
    }

    public function test_returns_422_when_user_has_no_nip(): void
    {
        $this->actingAsPegawai(nip: null);
        Http::fake();

        $this->getJson('/api/minta-barang/requests')
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'NIP'));

        Http::assertNothingSent();
    }

    public function test_requires_login(): void
    {
        Http::fake();

        $this->getJson('/api/minta-barang/requests')->assertUnauthorized();
        $this->postJson('/api/minta-barang/requests', ['lines' => [['stock_item_id' => 3, 'qty' => 1]]])->assertUnauthorized();
        Http::assertNothingSent();
    }
}
