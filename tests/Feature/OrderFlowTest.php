<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Service;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** MODUL III — alur bisnis 4 role end-to-end + perhitungan tagihan. */
class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $staff;

    private User $admin;

    private User $courier;

    private Service $kg;

    private Service $pcs;

    private ShippingZone $zone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->customer()->create();
        $this->staff = User::factory()->staff()->create();
        $this->admin = User::factory()->admin()->create();
        $this->courier = User::factory()->courier()->create();
        $this->kg = Service::factory()->create(['name' => 'Komplit', 'price' => 7000]);
        $this->pcs = Service::factory()->perPcs(35000)->create(['name' => 'Bedcover']);
        $this->zone = ShippingZone::factory()->create(['fee' => 10000]);
    }

    private function placeOrder(array $override = []): Order
    {
        $this->actingAs($this->customer)
            ->post(route('customer.orders.store'), $this->orderPayload($this->kg, $this->zone, $this->pcs, $override))
            ->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    /** Antar-jemput sampai cucian tiba di outlet (status Sudah Dijemput). */
    private function toPickedUp(Order $order): Order
    {
        $this->actingAs($this->admin)->post(route('admin.assignments.store', $order), ['task' => 'pickup', 'courier_id' => $this->courier->id])->assertSessionHasNoErrors();
        $this->actingAs($this->staff)->post(route('staff.orders.confirm', $order))->assertSessionHasNoErrors();
        $this->actingAs($this->courier)->post(route('courier.orders.picked-up', $order))->assertSessionHasNoErrors();

        return $order->fresh();
    }

    public function test_full_delivery_flow_with_all_four_roles(): void
    {
        $order = $this->placeOrder();

        $this->assertMatchesRegularExpression('/^WSH-\d{8}-001$/', $order->order_code);
        $this->assertSame(OrderStatus::PendingConfirmation, $order->status);
        // Estimasi awal: 2 bedcover x 35.000 + ongkir 10.000 (kiloan belum ditimbang)
        $this->assertSame(80000, $order->total_price);

        // Admin menugaskan kurir jemput, staff konfirmasi, kurir menjemput
        $order = $this->toPickedUp($order);
        $this->assertSame(OrderStatus::PickingUp, $order->status);
        $this->assertNotNull($order->picked_up_at);

        // Staff menimbang
        $kgItem = $order->items()->where('service_id', $this->kg->id)->firstOrFail();
        $this->actingAs($this->staff)->post(route('staff.orders.weigh', $order), ['weights' => [$kgItem->id => '3.5']])->assertSessionHasNoErrors();
        $order->refresh();
        // Total = (3,5 x 7.000) + (2 x 35.000) + 10.000
        $this->assertSame(104500, $order->total_price);
        $this->assertSame(OrderStatus::Weighed, $order->status);

        // Proses outlet (COD boleh langsung jalan)
        foreach ([OrderStatus::Washing, OrderStatus::Ironing, OrderStatus::ReadyForDelivery] as $expected) {
            $this->post(route('staff.orders.advance', $order));
            $this->assertSame($expected, $order->fresh()->status);
        }

        // Serah terima ke kurir butuh kurir pengantar
        $this->post(route('staff.orders.handover', $order))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.assignments.store', $order), ['task' => 'delivery', 'courier_id' => $this->courier->id]);
        $this->actingAs($this->staff)->post(route('staff.orders.handover', $order))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Delivering, $order->fresh()->status);

        // Kurir lain tidak boleh menyelesaikan; kurir yang ditugaskan boleh (COD dibayar tunai ke kurir)
        $other = User::factory()->courier()->create();
        \Illuminate\Support\Facades\Storage::fake('supabase');
        $photo = fn () => \Illuminate\Http\UploadedFile::fake()->image('terima.jpg', 640, 480)->size(300);
        $this->actingAs($other)->post(route('courier.orders.delivered', $order), ['delivery_proof' => $photo()])->assertForbidden();
        // Tanpa foto bukti penerimaan -> ditolak
        $this->actingAs($this->courier)->post(route('courier.orders.delivered', $order))->assertSessionHasErrors('delivery_proof');
        $this->assertSame(OrderStatus::Delivering, $order->fresh()->status);
        $this->post(route('courier.orders.delivered', $order), ['delivery_proof' => $photo()])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertTrue($order->isPaid());
        $this->assertNotNull($order->delivered_at);
        $this->assertNotNull($order->delivery_proof);
        \Illuminate\Support\Facades\Storage::disk('supabase')->assertExists($order->delivery_proof);

        // Terkunci
        $this->actingAs($this->staff)->post(route('staff.orders.advance', $order))->assertSessionHas('error');

        // Customer memberi rating & ulasan (sekali saja)
        $this->actingAs($this->customer)->post(route('customer.orders.review', $order), ['rating' => 5, 'comment' => 'Bersih & wangi'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'rating' => 5]);
        $this->post(route('customer.orders.review', $order), ['rating' => 1])->assertForbidden();

        $this->assertNull($order->logs()->whereNull('created_at')->first());
    }

    public function test_dropoff_flow_skips_courier_and_requires_payment_for_pickup(): void
    {
        $order = $this->placeOrder(['service_type' => 'dropoff', 'shipping_zone_id' => null, 'pickup_address' => null]);

        $this->assertSame(0, $order->delivery_fee);
        $this->assertNull($order->shipping_zone_id);
        $this->assertSame(70000, $order->total_price);   // 2 bedcover, tanpa ongkir

        $this->actingAs($this->staff);
        $this->post(route('staff.orders.confirm', $order));
        $this->post(route('staff.orders.receive', $order))->assertSessionHasNoErrors();

        $kgItem = $order->items()->where('service_id', $this->kg->id)->firstOrFail();
        $this->post(route('staff.orders.weigh', $order), ['weights' => [$kgItem->id => 2]]);
        foreach (range(1, 3) as $_) {
            $this->post(route('staff.orders.advance', $order));
        }
        $this->assertSame(OrderStatus::ReadyForDelivery, $order->fresh()->status);

        // Belum lunas -> tidak bisa diambil
        $this->post(route('staff.orders.handover', $order))->assertSessionHas('error');
        $this->post(route('staff.orders.pay', $order))->assertSessionHas('error');   // belum ada bukti bayar
        $order->forceFill(['payment_proof' => 'payment-proofs/bukti.png'])->save();
        $this->post(route('staff.orders.pay', $order));
        $this->post(route('staff.orders.handover', $order))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
    }

    public function test_transfer_must_be_paid_before_washing(): void
    {
        $order = $this->placeOrder(['payment_method' => 'transfer', 'payment_bank' => 'bri']);
        $this->assertSame('bri', $order->payment_bank);
        $order = $this->toPickedUp($order);
        $kgItem = $order->items()->where('service_id', $this->kg->id)->firstOrFail();

        $this->actingAs($this->staff)->post(route('staff.orders.weigh', $order), ['weights' => [$kgItem->id => 2]]);
        $this->post(route('staff.orders.advance', $order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::Weighed, $order->fresh()->status);

        $this->post(route('staff.orders.pay', $order))->assertSessionHas('error');   // belum ada bukti bayar
        $order->forceFill(['payment_proof' => 'payment-proofs/bukti.png'])->save();
        $this->post(route('staff.orders.pay', $order));
        $this->post(route('staff.orders.advance', $order));
        $this->assertSame(OrderStatus::Washing, $order->fresh()->status);
    }

    public function test_transfer_requires_bank_choice(): void
    {
        $this->actingAs($this->customer)
            ->post(route('customer.orders.store'), $this->orderPayload($this->kg, $this->zone, null, ['payment_method' => 'transfer']))
            ->assertSessionHasErrors('payment_bank');
    }

    public function test_weight_validation_rejects_zero_negative_and_missing(): void
    {
        $order = $this->toPickedUp($this->placeOrder());
        $kgItem = $order->items()->where('service_id', $this->kg->id)->firstOrFail();
        $this->actingAs($this->staff);

        foreach (['0', '-2', 'abc', '101', '1.555'] as $bad) {
            $this->post(route('staff.orders.weigh', $order), ['weights' => [$kgItem->id => $bad]])->assertSessionHasErrors();
        }
        $this->post(route('staff.orders.weigh', $order), ['weights' => []])->assertSessionHasErrors('weights');
        $this->post(route('staff.orders.weigh', $order), ['weights' => [$kgItem->id => 2, 9999 => 1]])->assertSessionHasErrors('weights');

        $this->assertSame(OrderStatus::PickingUp, $order->fresh()->status);
    }

    public function test_cannot_skip_statuses_or_pickup_without_assignment(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->staff)->post(route('staff.orders.advance', $order))->assertSessionHas('error');
        $this->post(route('staff.orders.pay', $order))->assertSessionHas('error');
        $this->post(route('staff.orders.receive', $order))->assertSessionHas('error');   // belum dikonfirmasi

        $this->post(route('staff.orders.confirm', $order));
        // Kurir yang tidak ditugaskan tidak boleh menjemput
        $this->actingAs($this->courier)->post(route('courier.orders.picked-up', $order))->assertForbidden();
        $this->assertSame(OrderStatus::PendingPickup, $order->fresh()->status);
    }

    public function test_only_admin_can_assign_and_only_active_couriers(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->staff)->post(route('admin.assignments.store', $order), ['task' => 'pickup', 'courier_id' => $this->courier->id])->assertForbidden();

        $inactive = User::factory()->courier()->inactive()->create();
        $this->actingAs($this->admin)->post(route('admin.assignments.store', $order), ['task' => 'pickup', 'courier_id' => $inactive->id])->assertSessionHasErrors('courier_id');
        $this->post(route('admin.assignments.store', $order), ['task' => 'pickup', 'courier_id' => $this->staff->id])->assertSessionHasErrors('courier_id');

        $this->post(route('admin.assignments.store', $order), ['task' => 'pickup', 'courier_id' => $this->courier->id])->assertSessionHasNoErrors();
        $this->assertSame($this->courier->id, $order->fresh()->pickup_courier_id);
    }

    public function test_pcs_only_order_can_be_weighed_without_weights(): void
    {
        $this->actingAs($this->customer)->post(route('customer.orders.store'), [
            'pickup_lat' => $this->pointAtKm(4.0)['lat'], 'pickup_lng' => $this->pointAtKm(4.0)['lng'], 'pickup_address' => 'Jalan Raya Telang Gang TeaBreak No 34, Telang',
            'pickup_schedule' => now()->addDay()->setTime(9, 0)->format('Y-m-d H:i'), 'payment_method' => 'cod',
            'items' => [['service_id' => $this->pcs->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors();
        $order = $this->toPickedUp(Order::firstOrFail());

        $this->actingAs($this->staff)->post(route('staff.orders.weigh', $order))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Weighed, $order->fresh()->status);
        $this->assertSame(45000, $order->fresh()->total_price);
    }

    public function test_order_validation_rules(): void
    {
        $this->actingAs($this->customer);
        $url = route('customer.orders.store');

        // Jadwal lampau, di luar jam operasional, terlalu jauh
        foreach ([now()->subDay(), now()->addDay()->setTime(23, 0), now()->addDays(30)] as $when) {
            $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['pickup_schedule' => $when->format('Y-m-d H:i')]))
                ->assertSessionHasErrors('pickup_schedule');
        }
        // Antar-jemput wajib alamat & zona
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['pickup_address' => null]))->assertSessionHasErrors('pickup_address');
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['pickup_lat' => null, 'pickup_lng' => null]))->assertSessionHasErrors('address_id');
        // Di luar jangkauan antar-jemput (±55 km dari outlet)
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['pickup_lat' => $this->pointAtKm(55.0)['lat'], 'pickup_lng' => $this->pointAtKm(55.0)['lng']]))->assertSessionHasErrors('address_id');
        // Layanan pcs tanpa jumlah
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['items' => [['service_id' => $this->pcs->id]]]))
            ->assertSessionHasErrors('items.0.quantity');
        // Layanan nonaktif & duplikat
        $off = Service::factory()->inactive()->create();
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['items' => [['service_id' => $off->id]]]))->assertSessionHasErrors('items.0.service_id');
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['items' => [['service_id' => $this->kg->id], ['service_id' => $this->kg->id]]]))->assertSessionHasErrors('items.0.service_id');
        // Metode bayar & jenis layanan ngawur
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['payment_method' => 'bitcoin']))->assertSessionHasErrors('payment_method');
        $this->post($url, $this->orderPayload($this->kg, $this->zone, null, ['service_type' => 'drone']))->assertSessionHasErrors('service_type');

        $this->assertSame(0, Order::count());
    }

    public function test_order_uses_saved_address_with_map_coordinates_and_blocks_foreign_address(): void
    {
        $mine = new Address(['label' => 'Rumah', 'address' => 'Graha Kamal No. 67, Telang', 'latitude' => $this->pointAtKm(4.0)['lat'], 'longitude' => $this->pointAtKm(4.0)['lng']]);
        $mine->user_id = $this->customer->id;
        $mine->save();

        $other = User::factory()->customer()->create();
        $theirs = new Address(['label' => 'Kos', 'address' => 'Jalan Raya Telang Gang Pop ce No. 54, Telang', 'latitude' => -7.3, 'longitude' => 112.7]);
        $theirs->user_id = $other->id;
        $theirs->save();

        $this->actingAs($this->customer)
            ->post(route('customer.orders.store'), $this->orderPayload($this->kg, $this->zone, null, ['pickup_address' => null, 'address_id' => $theirs->id]))
            ->assertSessionHasErrors('address_id');

        $this->post(route('customer.orders.store'), $this->orderPayload($this->kg, $this->zone, null, ['pickup_address' => null, 'address_id' => $mine->id]))
            ->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertStringContainsString('Graha Kamal No. 67', $order->pickup_address);
        $this->assertEquals($this->pointAtKm(4.0)['lat'], $order->pickup_lat);
        $this->assertEquals($this->pointAtKm(4.0)['lng'], $order->pickup_lng);
        // Jarak ±4,0 km dari outlet => Zona 2, ongkir Rp 10.000 dihitung server.
        $this->assertEquals(4.0, $order->distance_km);
        $this->assertSame('Zona 2 (3-7 km)', $order->shipping_zone_label);
        $this->assertSame(10000, $order->delivery_fee);
    }

    public function test_order_creation_is_atomic(): void
    {
        // Layanan tidak ada saat transaksi berjalan -> seluruh order harus dibatalkan (rollback).
        $this->expectException(ModelNotFoundException::class);

        try {
            app(OrderService::class)->create($this->customer, [
                'pickup_lat' => $this->pointAtKm(4.0)['lat'], 'pickup_lng' => $this->pointAtKm(4.0)['lng'], 'pickup_address' => 'Alamat panjang sekali',
                'pickup_schedule' => now()->addDay(), 'payment_method' => 'cod',
                'items' => [['service_id' => $this->kg->id], ['service_id' => 99999]],
            ]);
        } finally {
            $this->assertSame(0, Order::count());
            $this->assertSame(0, OrderItem::count());
            $this->assertSame(0, OrderStatusLog::count());
        }
    }

    public function test_customer_can_cancel_only_before_pickup(): void
    {
        $order = $this->placeOrder();
        $this->toPickedUp($order);
        $this->actingAs($this->customer)->post(route('customer.orders.cancel', $order))->assertForbidden();

        $second = $this->placeOrder();   // masih menunggu konfirmasi
        $this->actingAs($this->customer)->post(route('customer.orders.cancel', $second))->assertRedirect();
        $this->assertSame(OrderStatus::Cancelled, $second->fresh()->status);
    }

    public function test_order_codes_are_sequential_per_day(): void
    {
        $a = $this->placeOrder();
        $b = $this->placeOrder();
        $this->assertStringEndsWith('-001', $a->order_code);
        $this->assertStringEndsWith('-002', $b->order_code);
    }

    public function test_courier_can_reject_pickup_with_reason_and_admin_is_notified(): void
    {
        $order = $this->placeOrder();
        $this->actingAs($this->admin)->post(route('admin.assignments.store', $order), ['task' => 'pickup', 'courier_id' => $this->courier->id]);
        $this->actingAs($this->staff)->post(route('staff.orders.confirm', $order));

        // Alasan wajib diisi.
        $this->actingAs($this->courier)->post(route('courier.orders.reject-pickup', $order), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame($this->courier->id, $order->fresh()->pickup_courier_id);

        // Kurir lain tidak boleh menolak tugas orang lain.
        $this->actingAs(User::factory()->courier()->create())->post(route('courier.orders.reject-pickup', $order), ['reason' => 'Tidak sempat menjemput'])->assertForbidden();

        $this->actingAs($this->courier)->post(route('courier.orders.reject-pickup', $order), ['reason' => 'Kendaraan sedang bermasalah'])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertNull($order->pickup_courier_id);
        $this->assertSame('Kendaraan sedang bermasalah', $order->pickup_rejection_note);
        $this->assertSame($this->courier->id, $order->pickup_rejected_by);
        $this->assertSame(OrderStatus::PendingPickup, $order->status);

        $titles = $this->admin->notifications()->get()->pluck('data.title')->all();
        $this->assertContains('Penjemputan ditolak kurir', $titles);

        // Admin menugaskan ulang -> catatan penolakan dihapus.
        $this->actingAs($this->admin)->post(route('admin.assignments.store', $order), ['task' => 'pickup', 'courier_id' => $this->courier->id]);
        $this->assertNull($order->fresh()->pickup_rejection_note);
    }
}
