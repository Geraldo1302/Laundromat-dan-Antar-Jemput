<?php

namespace Tests\Feature;

use App\Services\ShippingFeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ongkir antar-jemput berdasarkan jarak: 0-3 km 5rb, 3-7 km 10rb, 7-12 km 15rb, >12 km +2rb/km. */
class ShippingFeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_tier_boundaries(): void
    {
        $s = app(ShippingFeeService::class);

        foreach ([
            [0.0, 5000, 'Zona 1 (0-3 km)'], [0.5, 5000, 'Zona 1 (0-3 km)'], [3.0, 5000, 'Zona 1 (0-3 km)'],
            [3.1, 10000, 'Zona 2 (3-7 km)'], [7.0, 10000, 'Zona 2 (3-7 km)'],
            [7.1, 15000, 'Zona 3 (7-12 km)'], [12.0, 15000, 'Zona 3 (7-12 km)'],
        ] as [$km, $fee, $zone]) {
            $q = $s->forDistance($km);
            $this->assertSame($fee, $q['fee'], "fee untuk {$km} km");
            $this->assertSame($zone, $q['zone']);
        }
    }

    public function test_beyond_12_km_adds_2000_per_started_km(): void
    {
        $s = app(ShippingFeeService::class);

        $this->assertSame(17000, $s->forDistance(12.1)['fee']);   // +1 km
        $this->assertSame(17000, $s->forDistance(13.0)['fee']);   // tepat 1 km di atas 12
        $this->assertSame(19000, $s->forDistance(13.1)['fee']);   // +2 km
        $this->assertSame(21000, $s->forDistance(14.2)['fee']);   // +3 km
        $this->assertSame(15000 + 18 * 2000, $s->forDistance(30.0)['fee']);
    }

    public function test_haversine_distance_and_range_limit(): void
    {
        $s = app(ShippingFeeService::class);

        $this->assertSame(0.0, $s->distanceKm($s->outlet()['lat'], $s->outlet()['lng']));
        $p = $this->pointAtKm(4.0);
        $this->assertEquals(4.0, $s->distanceKm($p['lat'], $p['lng']));
        $this->assertTrue($s->forDistance(30.0)['within_range']);
        $this->assertFalse($s->forDistance(30.1)['within_range']);
    }

    public function test_tariff_follows_admin_settings(): void
    {
        $admin = \App\Models\User::factory()->admin()->create();
        $payload = collect(config('washgo.settings'))->map(fn ($d) => $d[3])->all();
        $payload['ship_zone1_fee'] = '6000';
        $payload['ship_extra_per_km'] = '2500';
        $payload['outlet_lat'] = '-7.2000';

        $this->actingAs($admin)->put('/admin/settings', $payload)->assertSessionHasNoErrors();

        $s = app(ShippingFeeService::class);
        $this->assertSame(6000, $s->forDistance(1.0)['fee']);
        $this->assertSame(15000 + 2 * 2500, $s->forDistance(14.0)['fee']);

        // Validasi pengaturan lokasi
        $payload['outlet_lat'] = '999';
        $this->put('/admin/settings', $payload)->assertSessionHasErrors('outlet_lat');
    }

    public function test_address_page_shows_distance_and_fee(): void
    {
        $customer = \App\Models\User::factory()->customer()->create();
        $address = new \App\Models\Address(['label' => 'Rumah', 'address' => 'Jalan Raya Telang Indah Gang V No. 98, Telang', 'latitude' => $this->pointAtKm(4.0)['lat'], 'longitude' => $this->pointAtKm(4.0)['lng']]);
        $address->user_id = $customer->id;
        $address->is_default = true;
        $address->save();

        $this->actingAs($customer)->get('/dashboard/alamat')->assertOk()->assertSee('4,0 km')->assertSee('Zona 2 (3-7 km)');
        $this->get('/dashboard/orders/create')->assertOk()->assertSee('Jarak ke outlet');
        $this->get('/dashboard/alamat/baru')->assertOk()->assertSee('Jarak ke outlet');
    }
}
