<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** API pelanggan: hanya pesanan miliknya sendiri. */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()->with(['items.service', 'zone'])->latest()->paginate(10);

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request, OrderService $orders)
    {
        $order = $orders->create($request->user(), $request->validated());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);   // anti-IDOR

        return new OrderResource($order->load(['items.service', 'logs', 'zone', 'handler', 'pickupCourier', 'deliveryCourier']));
    }

    public function cancel(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('cancel', $order);

        return new OrderResource($workflow->cancel($order, $request->user()));
    }
}
