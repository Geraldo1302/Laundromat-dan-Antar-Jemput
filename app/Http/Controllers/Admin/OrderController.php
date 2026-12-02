<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Admin — mengelola seluruh transaksi (daftar, filter, detail, pembatalan). */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment' => ['nullable', Rule::enum(PaymentStatus::class)],
            'type' => ['nullable', Rule::enum(ServiceType::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $orders = Order::query()
            ->with(['customer', 'items.service', 'pickupCourier', 'deliveryCourier'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('order_code', 'like', "%{$term}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"))))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['payment'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('service_type', $v))
            ->between($filters['from'] ?? null, $filters['to'] ?? null)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => OrderStatus::cases(),
            'payments' => PaymentStatus::cases(),
            'types' => ServiceType::cases(),
        ]);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        $order->load(['items.service', 'logs.author', 'customer', 'zone', 'handler', 'pickupCourier', 'deliveryCourier', 'review', 'verifier']);

        return view('admin.orders.show', [
            'order' => $order,
            'couriers' => User::query()->where('role', Role::Courier->value)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function cancel(Request $request, Order $order, OrderWorkflow $workflow)
    {
        Gate::authorize('cancel', $order);

        $workflow->cancel($order, $request->user());

        return back()->with('success', "Pesanan {$order->order_code} dibatalkan.");
    }
}
