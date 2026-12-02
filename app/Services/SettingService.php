<?php

namespace App\Services;

use App\Models\Setting;

/**
 * MODUL II/III — Pengaturan sistem (key-value) dengan nilai bawaan dari config/washgo.php.
 * Dibaca sekali per request (singleton), lalu di-reset otomatis saat ada perubahan.
 */
class SettingService
{
    /** @var array<string, string|null>|null */
    private ?array $stored = null;

    /** @return array<string, array{0:string,1:string,2:string,3:string,4:array}> */
    public function definitions(): array
    {
        return config('washgo.settings', []);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->stored ??= Setting::query()->pluck('value', 'key')->all();

        $value = $this->stored[$key] ?? null;

        if ($value === null || $value === '') {
            return $this->definitions()[$key][3] ?? $default;
        }

        return $value;
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    /** @param  array<string, string|int|null>  $values */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, $this->definitions())) {
                continue;   // hanya kunci yang dikenal yang boleh disimpan
            }

            Setting::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }

        $this->stored = null;
    }
}
