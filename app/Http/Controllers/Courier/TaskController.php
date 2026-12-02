<?php

namespace App\Http\Controllers\Courier;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryProofRequest;
use App\Http\Requests\RejectPickupRequest;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Dashboard Kurir: tugas jemput, tugas antar, konfirmasi, dan riwayat. */
class TaskController extends Controller
{
    public const TABS = [
        'pickup' => 'Tugas Penjemputan',
        'delivery' => 'Tugas Pengantaran',
        'history' => 'Riwayat',
    ];

    public function index(Request $request)
    {
        $courier = $request->user();
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'pickup';
        $with = ['customer', 'items.service', 'zone'];

        $pickupQuery = Order::query()
            ->where('pickup_courier_id', $courier->id)
            ->where('status', OrderStatus::PendingPickup->value);

        $deliveryQuery = Order::query()
            ->where('delivery_courier_id', $courier->id)
            ->whereIn('status', [OrderStatus::ReadyForDelivery->value, OrderStatus::Delivering->value]);

        $counts = [
            'pickup' => (clone $pickupQuery)->count(),
            'delivery' => (clone $deliveryQuery)->count(),
            'history' => Order::query()->where('delivery_courier_id', $courier->id)->whereNotNull('delivered_at')->count(),
        ];

        $data = ['tab' => $tab, 'counts' => $counts];

        if ($tab === 'pickup') {
            $data['orders'] = $pickupQuery->with($with)->orderBy('pickup_schedule')->get();
        } elseif ($tab === 'delivery') {
            $data['orders'] = $deliveryQuery->with($with)->orderBy('pickup_schedule')->get();
        } else {
            $data['deliveries'] = Order::query()
                ->where('delivery_courier_id', $courier->id)
                ->whereNotNull('delivered_at')
                ->with($with)
                ->latest('delivered_at')
                ->paginate(10)
                ->withQueryString();
            $data['pickups'] = Order::query()
                ->where('pickup_courier_id', $courier->id)
                ->whereNotNull('picked_up_at')
                ->with($with)
                ->latest('picked_up_at')
                ->limit(15)
                ->get();
        }

        return view('courier.dashboard', $data);
    }

    public function pickedUp(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('courierTask', $order);
        $workflow->confirmPickedUp($order, $request->user());

        return redirect()->route('courier.dashboard', ['tab' => 'pickup'])
            ->with('success', "Cucian {$order->order_code} dikonfirmasi sudah dijemput. Bawa ke outlet.");
    }

    public function rejectPickup(RejectPickupRequest $request, Order $order, OrderWorkflow $workflow)
    {
        Gate::authorize('courierTask', $order);
        $workflow->rejectPickup($order, $request->user(), $request->validated('reason'));

        return redirect()->route('courier.dashboard', ['tab' => 'pickup'])
            ->with('success', "Penjemputan {$order->order_code} ditolak. Admin sudah diberi tahu dan akan menugaskan kurir lain.");
    }

    public function delivered(DeliveryProofRequest $request, Order $order, OrderWorkflow $workflow)
    {
        $workflow->confirmDelivered($order, $request->user(), $request->file('delivery_proof'));

        return redirect()->route('courier.dashboard', ['tab' => 'history'])
            ->with('success', "Pengantaran {$order->order_code} selesai. Terima kasih!");
    }
}
