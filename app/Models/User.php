<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * 'role' dan 'is_active' SENGAJA tidak ada di Fillable (anti mass-assignment):
 * keduanya hanya boleh diubah lewat kode yang eksplisit (admin / seeder).
 */
#[Fillable(['name', 'email', 'password', 'phone', 'address', 'vehicle_type', 'plate_number'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    // ---- Relasi ----
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function handledOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'handled_by');
    }

    /** Tugas penjemputan & pengantaran milik kurir. */
    public function pickupTasks(): HasMany
    {
        return $this->hasMany(Order::class, 'pickup_courier_id');
    }

    public function deliveryTasks(): HasMany
    {
        return $this->hasMany(Order::class, 'delivery_courier_id');
    }

    public function courierProfile(): HasOne
    {
        return $this->hasOne(CourierProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->orderBy('label');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    // ---- Helper RBAC ----
    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isStaff(): bool
    {
        return $this->role === Role::Staff;
    }

    public function isCourier(): bool
    {
        return $this->role === Role::Courier;
    }

    public function isCustomer(): bool
    {
        return $this->role === Role::Customer;
    }

    /** Buat token API baru; token asli hanya dikembalikan SEKALI (yang disimpan hanya hash-nya). */
    public function createApiToken(string $name = 'api', int $days = 30): string
    {
        $plain = Str::random(64);

        $this->apiTokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plain),
            'expires_at' => now()->addDays($days),
        ]);

        return $plain;
    }
}
