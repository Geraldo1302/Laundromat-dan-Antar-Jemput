<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ShippingFeeService;
use Illuminate\Http\Request;

/** MODUL IV — alamat tersimpan pelanggan beserta jarak & ongkir dari outlet. */
class AddressController extends Controller
{
    public function index(Request $request, ShippingFeeService $shipping)
    {
        $data = $request->user()->addresses()->get()->map(fn ($a) => [
            'id' => $a->id,
            'label' => $a->label,
            'address' => $a->address,
            'latitude' => $a->latitude,
            'longitude' => $a->longitude,
            'is_default' => $a->is_default,
        ] + $shipping->quote($a->latitude, $a->longitude));

        return response()->json(['data' => $data]);
    }
}
