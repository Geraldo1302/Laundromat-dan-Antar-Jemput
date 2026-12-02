<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CourierProfileSeeder::class,
            ServiceSeeder::class,
            ShippingZoneSeeder::class,
            DemoOrderSeeder::class,
        ]);
    }
}
