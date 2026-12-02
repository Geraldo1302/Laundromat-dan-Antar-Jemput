<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\WeatherService;

/** MODUL IV — cuaca terkini outlet (Open-Meteo) untuk widget landing page yang menyegarkan diri. */
class WeatherController extends Controller
{
    public function show(WeatherService $weather)
    {
        $data = $weather->current();

        if ($data === null) {
            return response()->json(['message' => 'Info cuaca sedang tidak tersedia.'], 503);
        }

        return response()->json(['data' => $data])->header('Cache-Control', 'no-store');
    }
}
