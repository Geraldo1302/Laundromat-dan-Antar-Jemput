<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['Cuci Komplit Kiloan', 'kg', 7000, 48, 'Cuci, kering, setrika, dan lipat rapi. Wangi tahan lama.'],
            ['Cuci Kering Kiloan', 'kg', 5000, 36, 'Cuci dan keringkan tanpa setrika. Hemat dan cepat.'],
            ['Setrika Saja', 'kg', 4000, 24, 'Setrika uap premium untuk pakaian bersih Anda.'],
            ['Express 24 Jam', 'kg', 12000, 24, 'Cuci komplit prioritas, selesai dalam 24 jam.'],
            ['Cuci Bedcover', 'pcs', 35000, 72, 'Bedcover & sprei besar, bersih higienis dan lembut.'],
            ['Cuci Selimut', 'pcs', 25000, 72, 'Selimut tebal dicuci dan dikeringkan sempurna.'],
        ];

        foreach ($services as [$name, $unit, $price, $hours, $desc]) {
            Service::updateOrCreate(['name' => $name], [
                'unit' => $unit, 'price' => $price, 'estimated_hours' => $hours,
                'description' => $desc, 'is_active' => true,
            ]);
        }
    }
}
