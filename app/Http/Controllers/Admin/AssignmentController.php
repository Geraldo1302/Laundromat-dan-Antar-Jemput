<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignCourierRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Admin — menentukan penugasan kurir (penjemputan & pengantaran). */
class AssignmentController extends Controller
{
    public const TABS = ['pickup' => 'Penjemputan', 'delivery' => 'Pengantaran'];

    public function index(Request $request)
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'pickup';

        $query = Order::query()
            ->where('service_type', ServiceType::Delivery->value)
            ->with(['customer', 'pickupCourier', 'deliveryCourier', 'pickupRejectedBy'])
            ->orderBy('pickup_schedule');

        if ($tab === 'pickup') {
            $query->whereIn('status', [OrderStatus::PendingConfirmation->value, OrderStatus::PendingPickup->value]);
        } else {
            // Pengantaran dapat ditugaskan sejak cucian diproses sampai belum selesai.
            $query->whereIn('status', [
                OrderStatus::PickingUp->value, OrderStatus::Weighed->value, OrderStatus::Washing->value,
                OrderStatus::Ironing->value, OrderStatus::ReadyForDelivery->value, OrderStatus::Delivering->value,
            ]);
        }

        $unassignedField = $tab === 'pickup' ? 'pickup_courier_id' : 'delivery_courier_id';

        return view('admin.assignments.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'tabBadges' => $this->tabBadges(),
            'orders' => $query->get(),
            'couriers' => User::query()->where('role', Role::Courier->value)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'unassignedField' => $unassignedField,
        ]);
    }

    /**
     * Jumlah pesanan yang masih menunggu kurir, per tab (ditampilkan sebagai angka di tab).
     *
     * @return array<string, int>
     */
    private function tabBadges(): array
    {
        $base = fn () => Order::query()->where('service_type', ServiceType::Delivery->value);

        return [
            'pickup' => $base()
                ->whereIn('status', [OrderStatus::PendingConfirmation->value, OrderStatus::PendingPickup->value])
                ->whereNull('pickup_courier_id')->count(),
            'delivery' => $base()
                ->whereIn('status', [
                    OrderStatus::PickingUp->value, OrderStatus::Weighed->value, OrderStatus::Washing->value,
                    OrderStatus::Ironing->value, OrderStatus::ReadyForDelivery->value, OrderStatus::Delivering->value,
                ])
                ->whereNull('delivery_courier_id')->count(),
        ];
    }

    public function store(AssignCourierRequest $request, Order $order, OrderWorkflow $workflow)
    {
        Gate::authorize('assign', $order);

        $courier = User::query()->findOrFail($request->validated('courier_id'));
        $workflow->assignCourier($order, $courier, $request->validated('task'), $request->user());

        return back()->with('success', "Kurir {$courier->name} ditugaskan untuk {$order->order_code}.");
    }
}
