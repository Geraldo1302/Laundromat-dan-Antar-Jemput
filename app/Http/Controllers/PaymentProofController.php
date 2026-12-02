<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Menampilkan bukti pembayaran lewat route terotorisasi (MODUL VI):
 * hanya pemilik pesanan, staff, dan admin. Tidak bergantung pada `php artisan storage:link`,
 * dan URL file tidak bisa ditebak/dibagikan ke orang lain.
 */
class PaymentProofController extends Controller
{
    public function show(Order $order)
    {
        Gate::authorize('viewProof', $order);

        $path = $order->payment_proof;
        abort_if(! $path || ! Storage::disk('public')->exists($path), 404, 'Bukti pembayaran tidak ditemukan.');

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'private, max-age=300']);
    }
}
