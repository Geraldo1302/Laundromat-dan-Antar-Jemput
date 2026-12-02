<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\Address;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Enums\Role;
use App\Notifications\OrderAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly ShippingFeeService $shipping,
    ) {}

    /**
     * Buat pesanan baru. order + order_items + log status awal disimpan dalam SATU transaksi
     * sehingga tidak pernah ada data menggantung.
     *
     * Antar-jemput : alamat dari `address_id` (alamat tersimpan, berkoordinat peta) atau `pickup_address` teks;
     *                ongkir dari zona.
     * Antar sendiri: alamat = outlet, ongkir 0, tanpa zona.
     *
     * @param  array{service_type?:string, address_id?:int|null, pickup_address?:?string, pickup_lat?:mixed, pickup_lng?:mixed, pickup_schedule:mixed, notes?:?string, payment_method:string, payment_bank?:?string, items:array<int,array{service_id:int, quantity?:int|null}>}  $data
     */
    public function create(User $customer, array $data): Order
    {
        return DB::transaction(function () use ($customer, $data) {
            $type = ServiceType::tryFrom((string) ($data['service_type'] ?? '')) ?? ServiceType::Delivery;
            $method = PaymentMethod::from($data['payment_method']);

            $lat = $lng = null;
            $quote = null;

            if ($type === ServiceType::Delivery) {
                if (! empty($data['address_id'])) {
                    $saved = Address::query()->where('user_id', $customer->id)->findOrFail($data['address_id']);
                    $address = $saved->label.' — '.$saved->address;
                    $lat = $saved->latitude;
                    $lng = $saved->longitude;
                } else {
                    $address = $data['pickup_address'];
                    $lat = isset($data['pickup_lat']) && $data['pickup_lat'] !== '' ? (float) $data['pickup_lat'] : null;
                    $lng = isset($data['pickup_lng']) && $data['pickup_lng'] !== '' ? (float) $data['pickup_lng'] : null;
                }

                if ($lat === null || $lng === null) {
                    throw ValidationException::withMessages(['address_id' => 'Pilih alamat yang titik lokasinya sudah ditandai di peta.']);
                }

                // Ongkir dihitung ulang di server dari jarak peta (tidak memercayai angka dari browser).
                $quote = $this->shipping->quote($lat, $lng);
                if (! $quote['within_range']) {
                    throw ValidationException::withMessages(['address_id' => "Alamat berjarak {$quote['distance_km']} km, di luar jangkauan antar-jemput ({$this->shipping->maxKm()} km)."]);
                }
            } else {
                $address = 'Diantar sendiri ke outlet: '.$this->settings->get('business_address');
            }

            $fee = $quote['fee'] ?? 0;

            $order = new Order([
                'order_code' => $this->generateCode(),
                'user_id' => $customer->id,
                'service_type' => $type,
                'distance_km' => $quote['distance_km'] ?? null,
                'shipping_zone_label' => $quote['zone'] ?? null,
                'pickup_address' => $address,
                'pickup_lat' => $lat,
                'pickup_lng' => $lng,
                'pickup_schedule' => $data['pickup_schedule'],
                'notes' => $data['notes'] ?? null,
                'delivery_fee' => $fee,
                'payment_method' => $method,
                'payment_bank' => $method === PaymentMethod::Transfer ? ($data['payment_bank'] ?? null) : null,
            ]);
            // Kolom yang tidak mass-assignable diisi eksplisit:
            $order->status = OrderStatus::PendingConfirmation;
            $order->payment_status = PaymentStatus::Unpaid;
            $order->save();

            $subtotal = 0;
            foreach ($data['items'] as $row) {
                $service = Service::active()->findOrFail($row['service_id']);
                // Layanan per-kg: berat baru diketahui setelah ditimbang. Layanan per-pcs: jumlah dari pelanggan.
                $qty = $service->isPerKg() ? 0 : (int) ($row['quantity'] ?? 1);
                $itemSubtotal = $qty * $service->price;
                $subtotal += $itemSubtotal;

                $order->items()->create([
                    'service_id' => $service->id,
                    'quantity_or_weight' => $qty,
                    'price_per_unit' => $service->price,   // snapshot harga
                    'subtotal' => $itemSubtotal,
                ]);
            }

            $order->total_price = $subtotal + $fee;
            $order->save();

            $order->logs()->create([
                'status' => OrderStatus::PendingConfirmation,
                'description' => $type === ServiceType::Dropoff
                    ? 'Pesanan dibuat (antar sendiri ke outlet). Menunggu konfirmasi staff.'
                    : 'Pesanan dibuat (antar-jemput). Menunggu konfirmasi staff.',
                'updated_by' => $customer->id,
            ]);

            // Beri tahu staff & admin aktif bahwa ada pesanan baru (ikon lonceng + angka di menu).
            $total = 'Rp '.number_format($order->total_price, 0, ',', '.');
            User::query()->whereIn('role', [Role::Staff->value, Role::Admin->value])->where('is_active', true)->get()->each(
                fn (User $u) => $u->notify(new OrderAlert(
                    $order,
                    'Pesanan baru',
                    "{$customer->name} membuat pesanan {$order->order_code} ({$type->short()}, estimasi {$total}).",
                    $u->isAdmin() ? route('admin.orders.show', $order) : route('staff.queue', ['tab' => 'new']),
                ))
            );

            return $order->load(['items.service', 'logs']);
        });
    }

    /** Kode unik per hari: WSH-YYYYMMDD-001, 002, ... */
    public function generateCode(): string
    {
        $prefix = 'WSH-'.now()->format('Ymd').'-';
        $sequence = Order::where('order_code', 'like', $prefix.'%')->count() + 1;

        while (Order::where('order_code', $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT))->exists()) {
            $sequence++;
        }

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
