<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('1#########'),
            'address' => 'Jl. '.fake()->streetName().' No. '.fake()->numberBetween(1, 99).', Telang',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    private function withRole(Role $role): static
    {
        return $this->state(fn () => ['role' => $role->value, 'is_active' => true]);
    }

    public function admin(): static
    {
        return $this->withRole(Role::Admin);
    }

    public function staff(): static
    {
        return $this->withRole(Role::Staff);
    }

    public function courier(): static
    {
        return $this->withRole(Role::Courier)->state(fn () => ['vehicle_type' => 'Motor', 'plate_number' => 'M 3895 BD']);
    }

    public function customer(): static
    {
        return $this->withRole(Role::Customer);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
