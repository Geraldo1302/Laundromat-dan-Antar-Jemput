<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

/** Quick Track publik: cukup kode order, tanpa login. Data sensitif TIDAK ditampilkan. */
class TrackController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-]+$/'],
        ]);

        $code = isset($data['code']) ? strtoupper(trim($data['code'])) : null;
        $order = $code ? Order::with('logs')->where('order_code', $code)->first() : null;

        return view('track', ['code' => $code, 'order' => $order]);
    }
}
