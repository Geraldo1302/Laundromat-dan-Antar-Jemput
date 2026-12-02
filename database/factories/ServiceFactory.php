<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Layanan '.fake()->unique()->word(),
            'unit' => 'kg',
            'price' => 7000,
            'estimated_hours' => 48,
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function perPcs(int $price = 35000): static
    {
        return $this->state(fn () => ['unit' => 'pcs', 'price' => $price]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
