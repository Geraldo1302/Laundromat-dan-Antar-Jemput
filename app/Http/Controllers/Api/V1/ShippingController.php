<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ShippingFeeService;
use Illuminate\Http\Request;

/** MODUL IV — tarif ongkir berdasarkan jarak (publik). */
class ShippingController extends Controller
{
    public function tariff(ShippingFeeService $shipping)
    {
        return response()->json(['data' => $shipping->tariff()]);
    }

    public function quote(Request $request, ShippingFeeService $shipping)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return response()->json(['data' => $shipping->quote((float) $data['lat'], (float) $data['lng'])]);
    }
}
