<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\CourierProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Arr;

/**
 * Angka pemberitahuan di menu samping (misalnya "Tugas Pengantaran (1)") untuk admin, staff, dan kurir.
 * Kunci: "nama.route" atau "nama.route:tab".
 */
class NavBadges
{
    /** @return array<string, int> */
    public static function for(User $user): array
    {
        return match (true) {
            $user->isAdmin() => self::admin() + Arr::except(self::staff(), ['staff.queue:new']),
            $user->isStaff() => self::staff(),
            $user->isCourier() => self::courier($user),
            default => [],
        };
    }

    /** @return array<string, int> */
    private static function staff(): array
    {
        $count = function (array $statuses, ?\Closure $extra = null): int {
            $query = Order::query()->whereIn('status', array_map(fn (OrderStatus $s) => $s->value, $statuses));

            return ($extra ? $extra($query) : $query)->count();
        };

        return [
            // Perlu dikonfirmasi
            'staff.queue:new' => $count([OrderStatus::PendingConfirmation]),
            // Cucian dijemput kurir siap ditimbang + antar-sendiri yang perlu diterima
            'staff.queue:pickup' => $count([OrderStatus::PickingUp])
                + $count([OrderStatus::PendingPickup], fn ($q) => $q->where('service_type', ServiceType::Dropoff->value)),
            // Sedang diproses outlet
            'staff.queue:outlet' => $count([OrderStatus::Weighed, OrderStatus::Washing, OrderStatus::Ironing]),
            // Siap diserahkan
            'staff.queue:delivery' => $count([OrderStatus::ReadyForDelivery]),
        ];
    }

    /** @return array<string, int> */
    private static function admin(): array
    {
        $needPickupCourier = Order::query()
            ->where('service_type', ServiceType::Delivery->value)
            ->whereIn('status', [OrderStatus::PendingConfirmation->value, OrderStatus::PendingPickup->value])
            ->whereNull('pickup_courier_id')->count();

        $needDeliveryCourier = Order::query()
            ->where('service_type', ServiceType::Delivery->value)
            ->whereIn('status', [
                OrderStatus::PickingUp->value, OrderStatus::Weighed->value, OrderStatus::Washing->value,
                OrderStatus::Ironing->value, OrderStatus::ReadyForDelivery->value, OrderStatus::Delivering->value,
            ])
            ->whereNull('delivery_courier_id')->count();

        return [
            'admin.assignments.index' => $needPickupCourier + $needDeliveryCourier,
            'admin.courier-applications.index' => CourierProfile::where('status', CourierProfile::PENDING)->count(),
            // Bukti pembayaran menunggu verifikasi
            'admin.orders.index' => Order::where('payment_status', PaymentStatus::PendingVerification->value)->count(),
        ];
    }

    /** @return array<string, int> */
    private static function courier(User $courier): array
    {
        return [
            'courier.dashboard:pickup' => Order::query()
                ->where('pickup_courier_id', $courier->id)
                ->where('status', OrderStatus::PendingPickup->value)->count(),
            'courier.dashboard:delivery' => Order::query()
                ->where('delivery_courier_id', $courier->id)
                ->whereIn('status', [OrderStatus::ReadyForDelivery->value, OrderStatus::Delivering->value])->count(),
        ];
    }
}