<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LandingAndServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shoe_washing_is_not_seeded(): void
    {
        $this->seed(ServiceSeeder::class);

        $this->assertSame(0, Service::where('name', 'like', '%sepatu%')->count());
        $this->assertGreaterThan(0, Service::count());
    }

    public function test_landing_shows_customer_reviews_above_cta_with_masked_names(): void
    {
        Http::fake();
        $customer = User::factory()->customer()->create(['name' => 'Andi Pratama']);
        $service = Service::factory()->create();
        $order = app(\App\Services\OrderService::class)->create($customer, $this->orderPayload($service, \App\Models\ShippingZone::factory()->create()));

        $review = new Review(['rating' => 5, 'comment' => 'Cucian wangi dan cepat sampai']);
        $review->order_id = $order->id;
        $review->user_id = $customer->id;
        $review->save();

        $html = $this->get('/')->assertOk()
            ->assertSee('Ulasan Pelanggan')->assertSee('Cucian wangi dan cepat sampai')
            ->assertSee('Andi P.')->assertDontSee('Andi Pratama')->getContent();

        // Bagian ulasan tampil SEBELUM kartu "Siap cucian bersih tanpa repot?"
        $this->assertLessThan(strpos($html, 'Siap cucian bersih tanpa repot?'), strpos($html, 'Cucian wangi dan cepat sampai'));
    }

    public function test_landing_without_reviews_shows_empty_state(): void
    {
        Http::fake();
        $this->get('/')->assertOk()->assertSee('Belum ada ulasan');
    }

    public function test_landing_weather_widget_is_self_refreshing(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => [
            'time' => '2026-12-01T10:15', 'temperature_2m' => 31.4, 'relative_humidity_2m' => 60,
            'precipitation' => 0, 'weather_code' => 1, 'wind_speed_10m' => 9.2, 'is_day' => 1,
        ]])]);

        $this->get('/')->assertOk()->assertSee('weatherWidget', false)->assertSee('Telang')->assertSee('Cerah Berawan');
    }
}
