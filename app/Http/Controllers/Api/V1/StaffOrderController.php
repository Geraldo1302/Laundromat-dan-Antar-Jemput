<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeighOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** API operasional petugas (antrean, jemput, timbang, ubah status, konfirmasi bayar). */
class StaffOrderController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab');

        $orders = Order::query()
            ->with(['items.service', 'customer', 'zone', 'handler', 'pickupCourier', 'deliveryCourier'])
            ->when(in_array($tab, ['new', 'pickup', 'outlet', 'delivery'], true), fn ($q) => $q->inTab($tab), fn ($q) => $q->active())
            ->orderBy('pickup_schedule')
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    public function show(Order $order)
    {
        return new OrderResource($order->load(['items.service', 'logs', 'zone', 'customer', 'handler', 'pickupCourier', 'deliveryCourier']));
    }

    public function confirm(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('operate', $order);

        return new OrderResource($workflow->confirm($order, $request->user()));
    }

    public function receive(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('operate', $order);

        return new OrderResource($workflow->receiveAtOutlet($order, $request->user()));
    }

    public function handover(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('operate', $order);

        return new OrderResource($workflow->handover($order, $request->user()));
    }

    public function weigh(WeighOrderRequest $request, Order $order, OrderWorkflow $workflow)
    {
        return new OrderResource($workflow->weigh($order, $request->validated('weights', []), $request->user()));
    }

    public function advance(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('operate', $order);

        return new OrderResource($workflow->advance($order, $request->user()));
    }

    public function pay(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('verifyPayment', $order);

        return new OrderResource($workflow->approvePayment($order, $request->user()));
    }
}
