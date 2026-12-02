<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Menampilkan foto bukti penerimaan lewat route terotorisasi (disk privat). */
class DeliveryProofController extends Controller
{
    public function show(Order $order)
    {
        Gate::authorize('viewDeliveryProof', $order);

        $path = $order->delivery_proof;

        abort_if(
            ! $path || ! Storage::disk('supabase')->exists($path),
            404,
            'Foto bukti penerimaan tidak ditemukan.'
        );

        return Storage::disk('supabase')->response(
            $path,
            null,
            ['Cache-Control' => 'private, max-age=300']
        );
    }
}
