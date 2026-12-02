<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\OrderService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** MODUL IV — REST API + konsumsi API eksternal. */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_endpoints(): void
    {
        Service::factory()->create(['name' => 'Aktif']);
        Service::factory()->inactive()->create(['name' => 'Mati']);

        $this->getJson('/api/v1/services')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Aktif');
    }

    public function test_shipping_tariff_and_quote_endpoints(): void
    {
        $this->getJson('/api/v1/shipping/tariff')->assertOk()
            ->assertJsonPath('data.zones.0.fee', 5000)->assertJsonPath('data.extra_per_km', 2000);

        $p = $this->pointAtKm(4.0);
        $this->getJson('/api/v1/shipping/quote?lat='.$p['lat'].'&lng='.$p['lng'])->assertOk()
            ->assertJsonPath('data.zone', 'Zona 2 (3-7 km)')->assertJsonPath('data.fee', 10000);
        $this->getJson('/api/v1/shipping/quote?lat=abc&lng=1')->assertStatus(422);
    }

    public function test_weather_endpoint_returns_fresh_data_and_503_on_failure(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => [
            'time' => '2026-12-01T10:15', 'temperature_2m' => 30.2, 'relative_humidity_2m' => 70, 'precipitation' => 1.2,
            'weather_code' => 61, 'wind_speed_10m' => 11, 'is_day' => 1,
        ]])]);

        $response = $this->getJson('/api/v1/weather')->assertOk()
            ->assertJsonPath('data.icon', 'cloud-rain')->assertJsonPath('data.city', 'Telang')
            ->assertJsonPath('data.observed_at', '2026-12-01T10:15');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        Cache::flush();
        Http::swap(new \Illuminate\Http\Client\Factory());   // hapus stub sebelumnya agar stub baru berlaku
        Http::fake(['api.open-meteo.com/*' => Http::response('error', 500)]);
        $this->getJson('/api/v1/weather')->assertStatus(503);
    }

    public function test_login_returns_token_and_me_works(): void
    {
        $user = User::factory()->customer()->create();

        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email', 'role']])->json('token');

        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer $token"])->assertOk()->assertJsonPath('data.email', $user->email);

        // Hanya hash yang disimpan
        $this->assertDatabaseMissing('api_tokens', ['token' => $token]);
        $this->assertDatabaseHas('api_tokens', ['token' => hash('sha256', $token)]);
    }

    public function test_invalid_credentials_and_missing_token(): void
    {
        $user = User::factory()->customer()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'x'])->assertStatus(422);
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/orders', ['Authorization' => 'Bearer palsu'])->assertUnauthorized();
    }

    public function test_logout_revokes_token_and_expired_token_is_rejected(): void
    {
        $user = User::factory()->customer()->create();
        $headers = $this->apiToken($user);

        $this->postJson('/api/v1/auth/logout', [], $headers)->assertOk();
        $this->getJson('/api/v1/auth/me', $headers)->assertUnauthorized();

        $headers = $this->apiToken($user);
        $user->apiTokens()->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/v1/auth/me', $headers)->assertUnauthorized();
    }

    public function test_customer_creates_and_reads_own_orders_via_api(): void
    {
        $customer = User::factory()->customer()->create();
        $kg = Service::factory()->create();
        $zone = ShippingZone::factory()->create(['fee' => 5000]);
        $headers = $this->apiToken($customer);

        $code = $this->postJson('/api/v1/orders', $this->orderPayload($kg, $zone), $headers)
            ->assertCreated()->assertJsonPath('data.status.value', 'pending_confirmation')
            ->assertJsonPath('data.total_price', 10000)->assertJsonPath('data.zone', 'Zona 2 (3-7 km)')->json('data.order_code');

        $this->getJson('/api/v1/orders', $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/orders/$code", $headers)->assertOk()->assertJsonCount(1, 'data.timeline');
    }

    public function test_api_validation_returns_422_json(): void
    {
        $customer = User::factory()->customer()->create();

        $this->postJson('/api/v1/orders', [], $this->apiToken($customer))
            ->assertStatus(422)->assertJsonValidationErrors(['items', 'pickup_address', 'pickup_schedule', 'address_id']);
    }

    public function test_api_idor_and_role_protection(): void
    {
        $a = User::factory()->customer()->create();
        $b = User::factory()->customer()->create();
        $order = app(OrderService::class)->create($a, $this->orderPayload(Service::factory()->create(), ShippingZone::factory()->create()));

        $this->getJson("/api/v1/orders/{$order->order_code}", $this->apiToken($b))->assertForbidden();
        $this->postJson("/api/v1/orders/{$order->order_code}/cancel", [], $this->apiToken($b))->assertForbidden();

        // customer tidak boleh ke endpoint staff / admin
        $this->getJson('/api/v1/staff/orders', $this->apiToken($a))->assertForbidden();
        $this->getJson('/api/v1/admin/stats', $this->apiToken($a))->assertForbidden();
        $this->postJson("/api/v1/staff/orders/{$order->order_code}/confirm", [], $this->apiToken($a))->assertForbidden();
    }

    public function test_staff_api_flow_and_workflow_errors_are_422(): void
    {
        $customer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $kg = Service::factory()->create(['price' => 8000]);
        $order = app(OrderService::class)->create($customer, $this->orderPayload($kg, ShippingZone::factory()->create(['fee' => 4000]), null, ['service_type' => 'dropoff']));
        $h = $this->apiToken($staff);
        $base = "/api/v1/staff/orders/{$order->order_code}";

        $this->postJson("$base/advance", [], $h)->assertStatus(422);        // loncat status
        $this->postJson("$base/receive", [], $h)->assertStatus(422);        // belum dikonfirmasi
        $this->postJson("$base/confirm", [], $h)->assertOk()->assertJsonPath('data.status.value', 'pending_pickup');
        $this->postJson("$base/receive", [], $h)->assertOk()->assertJsonPath('data.status.value', 'picking_up');

        $item = $order->items()->firstOrFail();
        $this->postJson("$base/weigh", ['weights' => [$item->id => 0]], $h)->assertStatus(422);
        $this->postJson("$base/weigh", ['weights' => [$item->id => 2.5]], $h)
            ->assertOk()->assertJsonPath('data.total_price', 20000)->assertJsonPath('data.status.value', 'weighed');   // antar sendiri: tanpa ongkir

        $this->getJson('/api/v1/staff/orders?tab=outlet', $h)->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_courier_api_only_sees_own_tasks(): void
    {
        $customer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $mine = User::factory()->courier()->create();
        $other = User::factory()->courier()->create();
        $order = app(OrderService::class)->create($customer, $this->orderPayload(Service::factory()->create(), ShippingZone::factory()->create()));

        $this->postJson("/api/v1/admin/orders/{$order->order_code}/assign", ['task' => 'pickup', 'courier_id' => $mine->id], $this->apiToken($admin))->assertOk();
        $this->postJson("/api/v1/staff/orders/{$order->order_code}/confirm", [], $this->apiToken($staff))->assertOk();

        $this->getJson('/api/v1/courier/tasks', $this->apiToken($mine))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/courier/tasks', $this->apiToken($other))->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/courier/orders/{$order->order_code}/picked-up", [], $this->apiToken($other))->assertForbidden();
        $this->postJson("/api/v1/courier/orders/{$order->order_code}/picked-up", [], $this->apiToken($mine))
            ->assertOk()->assertJsonPath('data.status.value', 'picking_up');
        $this->getJson('/api/v1/courier/tasks', $this->apiToken($customer))->assertForbidden();
    }

    public function test_admin_api_stats_and_service_crud(): void
    {
        $h = $this->apiToken(User::factory()->admin()->create());

        $this->getJson('/api/v1/admin/stats', $h)->assertOk()->assertJsonStructure(['data' => ['summary', 'top_services', 'monthly_revenue']]);

        $id = $this->postJson('/api/v1/admin/services', ['name' => 'Cuci Karpet', 'unit' => 'pcs', 'price' => 50000, 'estimated_hours' => 72], $h)
            ->assertCreated()->json('data.id');
        $this->putJson("/api/v1/admin/services/$id", ['name' => 'Cuci Karpet', 'unit' => 'pcs', 'price' => 55000, 'estimated_hours' => 72], $h)
            ->assertOk()->assertJsonPath('data.price', 55000);
        $this->deleteJson("/api/v1/admin/services/$id", [], $h)->assertOk();
        $this->assertDatabaseMissing('services', ['id' => $id]);

        $this->postJson('/api/v1/admin/services', ['name' => '', 'unit' => 'liter', 'price' => -5], $h)->assertStatus(422);
    }

    public function test_public_track_endpoint_is_minimal(): void
    {
        $customer = User::factory()->customer()->create(['name' => 'Rahasia']);
        $order = app(OrderService::class)->create($customer, $this->orderPayload(Service::factory()->create(), ShippingZone::factory()->create()));

        $json = $this->getJson('/api/v1/track/'.$order->order_code)->assertOk()->assertJsonPath('data.status.value', 'pending_confirmation');
        $this->assertStringNotContainsString('Rahasia', $json->getContent());
        $this->assertStringNotContainsString('Jl. Contoh', $json->getContent());
        $this->getJson('/api/v1/track/WSH-NOPE')->assertNotFound();
    }

    // ---------- Konsumsi API eksternal ----------

    public function test_weather_service_parses_external_api(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => [
            'temperature_2m' => 31.4, 'relative_humidity_2m' => 60, 'precipitation' => 0, 'weather_code' => 1, 'wind_speed_10m' => 9.2,
        ]])]);

        $w = app(WeatherService::class)->current();

        $this->assertSame('Cerah Berawan', $w['label']);
        $this->assertTrue($w['good_for_drying']);
        Http::assertSentCount(1);

        app(WeatherService::class)->current();     // hasil di-cache
        Http::assertSentCount(1);
    }

    public function test_landing_survives_external_api_failure(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response('error', 500)]);
        Service::factory()->create(['name' => 'Cuci Komplit']);

        $this->get('/')->assertOk()->assertSee('Cuci Komplit')->assertSee('Info cuaca sedang tidak tersedia');
    }
}
