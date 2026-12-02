<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PaymentProofController extends Controller
{
    public function show(Order $order)
    {
        Gate::authorize('viewProof', $order);

        $path = $order->payment_proof;

        abort_if(
            ! $path || ! Storage::disk('supabase')->exists($path),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        return Storage::disk('supabase')->response(
            $path,
            null,
            ['Cache-Control' => 'private, max-age=300']
        );
    }
}
