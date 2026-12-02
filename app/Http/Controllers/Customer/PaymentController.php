<?php

namespace App\Http\Controllers\Customer;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentProofRequest;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;

/** Riwayat transaksi & pembayaran pelanggan. */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $unpaidOrders = Order::with(['items.service', 'zone'])
            ->where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', PaymentStatus::Paid->value)
            ->latest()
            ->get();

        $paidOrders = Order::with(['items.service', 'zone'])
            ->where('user_id', $user->id)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->latest('paid_at')
            ->get();

        return view('customer.payments.index', [
            'unpaidOrders' => $unpaidOrders,
            'paidOrders' => $paidOrders,
        ]);
    }

    public function pay(PaymentProofRequest $request, Order $order, OrderWorkflow $workflow)
    {
        $validated = $request->validated();

        $workflow->submitPaymentProof(
            $order,
            PaymentMethod::from($validated['payment_method']),
            $validated['payment_bank'] ?? null,
            $request->file('payment_proof'),
            $request->user(),
        );

        return back()->with('success', "Bukti pembayaran {$order->order_code} berhasil diunggah dan menunggu konfirmasi staff.");
    }
}
