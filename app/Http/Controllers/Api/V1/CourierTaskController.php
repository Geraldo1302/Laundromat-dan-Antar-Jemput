<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryProofRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** MODUL IV — API kurir: tugas jemput/antar milik sendiri + konfirmasi. */
class CourierTaskController extends Controller
{
    public function index(Request $request)
    {
        $id = $request->user()->id;

        $orders = Order::query()
            ->with(['items.service', 'customer', 'zone'])
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('pickup_courier_id', $id)->where('status', OrderStatus::PendingPickup->value))
                ->orWhere(fn ($w) => $w->where('delivery_courier_id', $id)
                    ->whereIn('status', [OrderStatus::ReadyForDelivery->value, OrderStatus::Delivering->value])))
            ->orderBy('pickup_schedule')
            ->get();

        return OrderResource::collection($orders);
    }

    public function pickedUp(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('courierTask', $order);

        return new OrderResource($workflow->confirmPickedUp($order, $request->user()));
    }

    public function delivered(DeliveryProofRequest $request, Order $order, OrderWorkflow $workflow)
    {
        // Multipart: field "delivery_proof" (foto bukti penerimaan) wajib.
        return new OrderResource($workflow->confirmDelivered($order, $request->user(), $request->file('delivery_proof')));
    }
}
