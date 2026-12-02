<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * MODUL IV — Konsumsi API eksternal (Open-Meteo, gratis tanpa API key).
 * Dipakai di landing page untuk widget "Cuaca Jemur" di kota outlet.
 * Gagal/timeout TIDAK boleh merusak halaman: kembalikan null.
 */
class WeatherService
{
    /** @return array{temperature:float, humidity:int, precipitation:float, wind:float, label:string, good_for_drying:bool, tip:string, city:string}|null */
    public function current(): ?array
    {
        $cfg = config('services.weather');

        // Cache singkat (60 dtk) agar data nyaris realtime namun API eksternal tidak dibanjiri.
        $data = Cache::remember('weather.current', now()->addSeconds((int) ($cfg['cache_seconds'] ?? 60)), function () use ($cfg) {
            try {
                $response = Http::timeout(3)->retry(1, 200, throw: false)->acceptJson()->get($cfg['url'], [
                    'latitude' => $cfg['latitude'],
                    'longitude' => $cfg['longitude'],
                    'current' => 'temperature_2m,relative_humidity_2m,precipitation,weather_code,wind_speed_10m,is_day',
                    'timezone' => $cfg['timezone'],
                ]);

                if ($response->failed() || ! $response->json('current')) {
                    return ['ok' => false];
                }

                return ['ok' => true] + $response->json('current');
            } catch (Throwable $e) {
                Log::warning('Weather API gagal: '.$e->getMessage());

                return ['ok' => false];
            }
        });

        if (! ($data['ok'] ?? false)) {
            // Jangan simpan kegagalan terlalu lama.
            Cache::put('weather.current', $data, now()->addSeconds(20));

            return null;
        }

        return $this->present($data, $cfg['city']);
    }

    /** @param array<string,mixed> $c */
    private function present(array $c, string $city): array
    {
        $code = (int) ($c['weather_code'] ?? 0);
        $rain = (float) ($c['precipitation'] ?? 0);
        $humidity = (int) ($c['relative_humidity_2m'] ?? 0);
        $good = $rain <= 0 && $code <= 3 && $humidity < 80;

        return [
            'temperature' => (float) ($c['temperature_2m'] ?? 0),
            'humidity' => $humidity,
            'precipitation' => $rain,
            'wind' => (float) ($c['wind_speed_10m'] ?? 0),
            'label' => $this->label($code),
            'good_for_drying' => $good,
            'tip' => $good
                ? 'Cuaca bagus untuk menjemur — cucian kering lebih cepat!'
                : 'Cuaca kurang mendukung menjemur. Serahkan ke mesin pengering kami.',
            'city' => $city,
            'icon' => $this->icon($code, (int) ($c['is_day'] ?? 1) === 1),
            'observed_at' => $c['time'] ?? null,          // waktu pengamatan (zona waktu outlet)
            'checked_at' => now()->toIso8601String(),     // kapan server terakhir mengambil data
        ];
    }

    private function icon(int $code, bool $day): string
    {
        return match (true) {
            $code >= 95 => 'cloud-lightning',
            ($code >= 51 && $code <= 67) || ($code >= 80 && $code <= 82) => 'cloud-rain',
            $code >= 3 => 'cloud',
            default => $day ? 'sun' : 'moon',
        };
    }

    /** Terjemahan kode cuaca WMO (ringkas). */
    private function label(int $code): string
    {
        return match (true) {
            $code === 0 => 'Cerah',
            $code <= 2 => 'Cerah Berawan',
            $code === 3 => 'Berawan',
            $code >= 45 && $code <= 48 => 'Berkabut',
            $code >= 51 && $code <= 67 => 'Hujan',
            $code >= 80 && $code <= 82 => 'Hujan Lokal',
            $code >= 95 => 'Badai Petir',
            default => 'Berawan',
        };
    }
}
