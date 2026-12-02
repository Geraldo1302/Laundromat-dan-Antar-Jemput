<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Service;
use App\Services\ShippingFeeService;
use App\Services\WeatherService;

class LandingController extends Controller
{
    public function __invoke(WeatherService $weather, ShippingFeeService $shipping)
    {
        // Ulasan terbaru yang berkomentar lebih dulu, lalu rating tertinggi (maks. 6 kartu).
        $reviews = Review::query()
            ->with('customer:id,name')
            ->orderByRaw('CASE WHEN comment IS NULL OR comment = \'\' THEN 1 ELSE 0 END')
            ->orderByDesc('rating')
            ->latest()
            ->limit(6)
            ->get();

        return view('landing', [
            'services' => Service::active()->orderBy('price')->get(),
            'tariff' => $shipping->tariff(),
            'weather' => $weather->current(),   // MODUL IV: konsumsi API eksternal
            'reviews' => $reviews,
            'reviewStats' => ['count' => Review::count(), 'avg' => (float) Review::avg('rating')],
        ]);
    }
}
