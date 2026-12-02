<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['Zona 1 (0-3 km)', 'Sekitar outlet / Telang', 5000],
            ['Zona 2 (3-7 km)', 'Kamal / Socah', 10000],
            ['Zona 3 (7-12 km)', 'Bangkalan Kota', 15000],
        ];

        foreach ($zones as [$name, $desc, $fee]) {
            ShippingZone::updateOrCreate(['name' => $name], ['description' => $desc, 'fee' => $fee, 'is_active' => true]);
        }
    }
}
