<?php

namespace App\Services;

/**
 * Ongkos antar-jemput berdasarkan JARAK dari outlet ke titik alamat di peta.
 *
 *   0 - 3 km   -> Zona 1  (default Rp 5.000)
 *   3 - 7 km   -> Zona 2  (default Rp 10.000)
 *   7 - 12 km  -> Zona 3  (default Rp 15.000)
 *   > 12 km    -> tarif Zona 3 + Rp 2.000 untuk setiap 1 km (dibulatkan ke atas) di atas 12 km
 *
 * Jarak = garis lurus (rumus haversine) dibulatkan 1 desimal. Perhitungan SELALU diulang di server
 * saat pesanan dibuat, sehingga tarif tidak bisa dimanipulasi dari browser.
 */
class ShippingFeeService
{
    public const EARTH_RADIUS_KM = 6371.0088;

    public function __construct(private readonly SettingService $settings) {}

    public function outlet(): array
    {
        return [
            'lat' => (float) $this->settings->get('outlet_lat'),
            'lng' => (float) $this->settings->get('outlet_lng'),
        ];
    }

    public function maxKm(): int
    {
        return $this->settings->int('ship_max_km', 30);
    }

    /** Jarak garis lurus outlet -> titik (km, 1 desimal). */
    public function distanceKm(float $lat, float $lng): float
    {
        $outlet = $this->outlet();

        $dLat = deg2rad($lat - $outlet['lat']);
        $dLng = deg2rad($lng - $outlet['lng']);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($outlet['lat'])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return round(self::EARTH_RADIUS_KM * 2 * asin(min(1, sqrt($a))), 1);
    }

    /** @return array{distance_km: float, zone: string, fee: int, within_range: bool} */
    public function quote(float $lat, float $lng): array
    {
        $km = $this->distanceKm($lat, $lng);

        return $this->forDistance($km);
    }

    /** @return array{distance_km: float, zone: string, fee: int, extra_km: int, extra_fee: int, within_range: bool} */
    public function forDistance(float $km): array
    {
        $km = round($km, 1);
        $z1 = $this->settings->int('ship_zone1_fee', 5000);
        $z2 = $this->settings->int('ship_zone2_fee', 10000);
        $z3 = $this->settings->int('ship_zone3_fee', 15000);
        $extra = $this->settings->int('ship_extra_per_km', 2000);

        $over = 0;

        if ($km <= 3) {
            [$zone, $fee] = ['Zona 1 (0-3 km)', $z1];
        } elseif ($km <= 7) {
            [$zone, $fee] = ['Zona 2 (3-7 km)', $z2];
        } elseif ($km <= 12) {
            [$zone, $fee] = ['Zona 3 (7-12 km)', $z3];
        } else {
            $over = (int) ceil(round($km - 12, 1));
            [$zone, $fee] = ["Di atas 12 km (+{$over} km)", $z3 + $over * $extra];
        }

        return [
            'distance_km' => $km,
            'zone' => $zone,
            'fee' => $fee,
            'extra_km' => $over,                 // km tambahan di atas 12 km (0 bila tidak ada)
            'extra_fee' => $over * $extra,       // total tambahan = extra_km x tarif per km
            'within_range' => $km <= $this->maxKm(),
        ];
    }

    /** Tabel tarif untuk landing page & JavaScript peta. */
    public function tariff(): array
    {
        return [
            'zones' => [
                ['label' => 'Zona 1', 'range' => '0 – 3 km', 'fee' => $this->settings->int('ship_zone1_fee', 5000)],
                ['label' => 'Zona 2', 'range' => '3 – 7 km', 'fee' => $this->settings->int('ship_zone2_fee', 10000)],
                ['label' => 'Zona 3', 'range' => '7 – 12 km', 'fee' => $this->settings->int('ship_zone3_fee', 15000)],
            ],
            'extra_per_km' => $this->settings->int('ship_extra_per_km', 2000),
            'max_km' => $this->maxKm(),
            'outlet' => $this->outlet(),
        ];
    }
}
