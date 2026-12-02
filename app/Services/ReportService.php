<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** Omzet = total order lunas yang tidak dibatalkan. */
    private function revenueQuery(): Builder
    {
        return Order::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where('status', '!=', OrderStatus::Cancelled->value);
    }

    /** @return array{revenue:int, orders_today:int, active_orders:int, customers:int, couriers:int, unassigned:int, avg_rating:float, reviews:int} */
    public function summary(): array
    {
        $statusesNeedingPickup = [OrderStatus::PendingConfirmation->value, OrderStatus::PendingPickup->value];

        return [
            'revenue' => (int) $this->revenueQuery()->sum('total_price'),
            'orders_today' => Order::whereDate('created_at', today())->count(),
            'active_orders' => Order::active()->count(),
            'customers' => User::where('role', 'customer')->count(),
            'couriers' => User::where('role', 'courier')->where('is_active', true)->count(),
            // Antar-jemput yang masih menunggu dijemput tetapi belum punya kurir penjemput.
            'unassigned' => Order::where('service_type', 'delivery')
                ->whereIn('status', $statusesNeedingPickup)
                ->whereNull('pickup_courier_id')
                ->count(),
            'avg_rating' => round((float) Review::avg('rating'), 1),
            'reviews' => Review::count(),
        ];
    }

    /** @return Collection<int, object{service_id:int, name:string, orders_count:int, revenue:int}> */
    public function topServices(int $limit = 5): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('services', 'services.id', '=', 'order_items.service_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('order_items.service_id', 'services.name')
            ->orderByDesc('orders_count')
            ->limit($limit)
            ->get([
                'order_items.service_id',
                'services.name',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('COALESCE(SUM(order_items.subtotal),0) as revenue'),
            ]);
    }

    /**
     * Omzet N bulan terakhir (dihitung di PHP agar portabel di SQLite/MySQL/PostgreSQL).
     *
     * @return Collection<int, array{label:string, total:int}>
     */
    public function monthlyRevenue(int $months = 6): Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $byMonth = $this->revenueQuery()
            ->where('created_at', '>=', $start)
            ->get(['total_price', 'created_at'])
            ->groupBy(fn (Order $o) => $o->created_at->format('Y-m'))
            ->map(fn (Collection $g) => (int) $g->sum('total_price'));

        return collect(range(0, $months - 1))->map(function (int $i) use ($start, $byMonth) {
            /** @var Carbon $month */
            $month = $start->copy()->addMonths($i);

            return ['label' => $month->translatedFormat('M Y'), 'total' => $byMonth->get($month->format('Y-m'), 0)];
        });
    }

    /** Query rekap transaksi untuk laporan (filter tanggal + status). */
    public function reportQuery(?string $from, ?string $to, ?string $status = null): Builder
    {
        return Order::query()
            ->with(['customer', 'items.service'])
            ->between($from, $to)
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->latest();
    }

    /** @return array{orders:int, paid:int, revenue:int, outstanding:int} */
    public function totals(Builder $query): array
    {
        $rows = (clone $query)->setEagerLoads([])->reorder()->get(['status', 'payment_status', 'total_price']);
        $valid = $rows->filter(fn (Order $o) => $o->status !== OrderStatus::Cancelled);

        return [
            'orders' => $rows->count(),
            'paid' => $valid->where('payment_status', PaymentStatus::Paid)->count(),
            'revenue' => (int) $valid->where('payment_status', PaymentStatus::Paid)->sum('total_price'),
            'outstanding' => (int) $valid->where('payment_status', PaymentStatus::Unpaid)->sum('total_price'),
        ];
    }
}
