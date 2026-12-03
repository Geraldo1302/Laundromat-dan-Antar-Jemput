<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PaymentProofController extends Controller
{
    public function show(Order $order)
    {
        // Pastikan pengguna memiliki hak akses
        Gate::authorize('viewProof', $order);

        // Ambil lokasi file bukti pembayaran
        $path = $order->payment_proof;

        // Pastikan path tersedia
        abort_if(
            empty($path),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        // Testing menggunakan public, production menggunakan disk konfigurasi
        $diskName = app()->environment('testing')
            ? 'public'
            : config('filesystems.payment_proofs_disk', 'supabase');

        $disk = Storage::disk($diskName);

        // Pastikan file benar-benar tersedia
        abort_if(
            ! $disk->exists($path),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        // Tampilkan file secara privat
        return $disk->response(
            $path,
            null,
            [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
                'X-Frame-Options' => 'DENY',
            ]
        );
    }
}
