<?php

namespace App\Http\Controllers\Customer;

use App\Enums\PaymentMethod;
use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentProofRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Service;
use App\Services\OrderService;
use App\Services\OrderWorkflow;
use App\Services\ShippingFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function create(Request $request, ShippingFeeService $shipping)
    {
        $addresses = $request->user()->addresses()->get();
        $quotes = $addresses->mapWithKeys(fn ($a) => [$a->id => $shipping->quote($a->latitude, $a->longitude)]);

        return view('customer.orders.create', [
            'quotes' => $quotes,
            'preselected' => $addresses->contains('id', (int) $request->query('address')) ? (int) $request->query('address') : null,
            'tariff' => $shipping->tariff(),
            'services' => Service::active()->orderBy('name')->get(),
            'addresses' => $addresses,
            'serviceTypes' => ServiceType::cases(),
        ]);
    }

    public function store(StoreOrderRequest $request, OrderService $orders)
    {
        $order = $orders->create($request->user(), $request->validated());

        return redirect()->route('customer.orders.show', $order)
            ->with('success', "Pesanan {$order->order_code} berhasil dibuat. Menunggu konfirmasi staff; tagihan & bukti bayar tersedia setelah cucian ditimbang.");
    }

    public function paymentPage(Order $order)
    {
        Gate::authorize('pay', $order);

        if (! $order->isWeighed()) {
            return redirect()->to(route('customer.dashboard').'#transaksi')
                ->with('error', 'Pembayaran baru bisa dilakukan setelah cucian ditimbang oleh staff.');
        }

        if ($order->isPaid()) {
            return redirect()->route('customer.orders.show', $order)
                ->with('success', "Pesanan {$order->order_code} sudah lunas.");
        }

        $order->load(['items.service', 'zone']);

        return view('customer.orders.pay', ['order' => $order]);
    }

    public function uploadPaymentProof(PaymentProofRequest $request, Order $order, OrderWorkflow $workflow)
    {
        $validated = $request->validated();

        $workflow->submitPaymentProof(
            $order,
            PaymentMethod::from($validated['payment_method']),
            $validated['payment_bank'] ?? null,
            $request->file('payment_proof'),
            $request->user(),
        );

        return redirect()->to(route('customer.dashboard').'#transaksi')
            ->with('success', "Bukti pembayaran {$order->order_code} berhasil diunggah dan menunggu konfirmasi staff.");
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        $order->load(['items.service', 'logs.author', 'zone', 'handler', 'pickupCourier', 'deliveryCourier', 'review']);

        return view('customer.orders.show', ['order' => $order]);
    }

    public function cancel(Request $request, Order $order, OrderWorkflow $workflow)
    {
        Gate::authorize('cancel', $order);

        $workflow->cancel($order, $request->user());

        return back()->with('success', 'Pesanan dibatalkan.');
    }

    public function nota(Order $order)
    {
        Gate::authorize('viewNota', $order);

        $order->load(['items.service', 'customer', 'zone']);

        return view('customer.orders.nota', ['order' => $order]);
    }
}
