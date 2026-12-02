<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Verifikasi bukti pembayaran — khusus Staff (/staff). Admin tidak memiliki akses. */
class PaymentVerificationController extends Controller
{
    public function approve(Request $request, Order $order, OrderWorkflow $workflow)
    {
        Gate::authorize('verifyPayment', $order);
        $workflow->approvePayment($order, $request->user());

        return back()->with('success', "Pembayaran pesanan {$order->order_code} telah dikonfirmasi LUNAS.");
    }

    public function reject(Request $request, Order $order, OrderWorkflow $workflow)
    {
        Gate::authorize('verifyPayment', $order);

        $validated = $request->validate([
            'payment_rejection_note' => ['required', 'string', 'max:255'],
        ], [
            'payment_rejection_note.required' => 'Alasan penolakan wajib diisi agar pelanggan tahu kekurangannya.',
            'payment_rejection_note.max' => 'Alasan penolakan maksimal 255 karakter.',
        ]);

        $workflow->rejectPayment($order, $validated['payment_rejection_note'], $request->user());

        return back()->with('success', "Bukti pembayaran {$order->order_code} ditolak. Pelanggan diminta mengunggah ulang.");
    }
}
