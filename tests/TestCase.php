<?php

namespace Tests;

use App\Models\Service;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Test tidak bergantung pada hasil build Vite (CI menjalankan test sebelum build).
        $this->withoutVite();
    }

    /**
     * Titik di peta yang berjarak $km kilometer (lurus ke utara) dari outlet yang sedang dikonfigurasi.
     * Dengan begini tes tidak bergantung pada lokasi outlet di config/Pengaturan Sistem.
     *
     * @return array{lat: float, lng: float}
     */
    protected function pointAtKm(float $km): array
    {
        $outlet = app(\App\Services\ShippingFeeService::class)->outlet();

        return ['lat' => round($outlet['lat'] + $km / 111.1949, 7), 'lng' => $outlet['lng']];
    }

    /** Payload valid untuk membuat order (satu layanan kiloan + satu pcs). */
    protected function orderPayload(Service $kg, ShippingZone $zone, ?Service $pcs = null, array $override = []): array
    {
        $items = [['service_id' => $kg->id]];
        $point = $this->pointAtKm(4.0);   // Zona 2 (Rp 10.000)
        if ($pcs) {
            $items[] = ['service_id' => $pcs->id, 'quantity' => 2];
        }

        return array_merge([
            // Titik ±4,0 km dari outlet default => Zona 2 (Rp 10.000). Parameter $zone dipertahankan demi kompatibilitas.
            'pickup_address' => 'Jl. Contoh Raya No. 10, Telang',
            'pickup_lat' => $point['lat'],
            'pickup_lng' => $point['lng'],
            'pickup_schedule' => now()->addDay()->setTime(10, 0)->format('Y-m-d H:i'),
            'notes' => 'Pisahkan baju putih',
            'payment_method' => 'cod',
            'items' => $items,
        ], $override);
    }

    protected function apiToken(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createApiToken('test')];
    }
}
