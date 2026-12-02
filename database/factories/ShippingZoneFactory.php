<?php

namespace Database\Factories;

use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ShippingZone> */
class ShippingZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Zona '.fake()->unique()->numberBetween(1, 9999),
            'description' => 'Radius '.fake()->numberBetween(1, 15).' km',
            'fee' => 5000,
            'is_active' => true,
        ];
    }
}
