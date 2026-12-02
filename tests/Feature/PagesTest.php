<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderWorkflow;
use App\Models\ShippingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** MODUL I/VII — seluruh halaman utama dapat dirender (data dibuat lewat factory, bukan seeder). */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    /** Data minimal untuk uji halaman: admin, pelanggan, 1 layanan, 1 zona, dan 1 pesanan lunas. */
    private function makeData(): array
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@washgo.test']);
        $staff = User::factory()->staff()->create();
        $courier = User::factory()->courier()->create();
        $customer = User::factory()->customer()->create(['email' => 'customer@washgo.test']);
        $service = Service::factory()->create();
        $zone = ShippingZone::factory()->create();

        $order = app(OrderService::class)->create($customer, $this->orderPayload($service, $zone));
        $workflow = app(OrderWorkflow::class);
        $workflow->assignCourier($order, $courier, 'pickup', $admin);
        $workflow->confirm($order, $staff);
        $workflow->confirmPickedUp($order, $courier);
        $workflow->weigh($order, [$order->items()->first()->id => 3], $staff);
        $workflow->markPaid($order, $staff);

        return [$admin, $customer, $order, $courier];
    }

    public function test_every_page_renders_with_seeded_data(): void
    {
        Http::fake();
        [$admin, $customer, $order, $courier] = $this->makeData();

        foreach (['/', '/spa', '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }

        foreach (['/admin', '/admin/services', '/admin/services/create', '/admin/zones', '/admin/zones/create', '/admin/users', '/admin/users/create',
            '/admin/reports', '/admin/reports/print', '/staff?tab=new', '/staff?tab=pickup', '/staff?tab=outlet', '/staff?tab=delivery', '/profile',
            '/admin/orders', '/admin/assignments', '/admin/assignments?tab=delivery', '/admin/customers', '/admin/couriers', '/admin/couriers/create', '/admin/settings'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($customer)->get('/dashboard')->assertOk()->assertSee('Cucian yang sedang berjalan');
        $this->actingAs($customer)->get('/dashboard/orders/create')->assertOk();
        $this->actingAs($customer)->get('/dashboard/alamat')->assertOk();
        $this->actingAs($customer)->get('/dashboard/alamat/baru')->assertOk();
        $this->actingAs($customer)->get('/dashboard/pembayaran')->assertOk();
        $this->actingAs($courier)->get('/courier')->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee($order->order_code);
        $this->actingAs($admin)->get(route('admin.customers.show', $customer))->assertOk();

        $weighed = Order::where('user_id', $customer->id)->get()->first(fn ($o) => $o->isWeighed() && $o->isPaid());
        foreach (Order::where('user_id', $customer->id)->get() as $order) {
            $this->actingAs($customer)->get(route('customer.orders.show', $order))->assertOk();
        }
        if ($weighed) {
            $this->actingAs($customer)->get(route('customer.orders.nota', $weighed))->assertOk()->assertSee('NOTA DIGITAL');
        }
    }

    public function test_admin_updates_system_settings_and_they_apply(): void
    {
        $admin = User::factory()->admin()->create();
        $payload = collect(config('washgo.settings'))->map(fn ($d) => $d[3])->all();
        $payload['business_name'] = 'WashGo Telang';
        $payload['ops_close_hour'] = '18';

        $this->actingAs($admin)->put('/admin/settings', $payload)->assertRedirect('/admin/settings');
        $this->assertSame('WashGo Telang', \App\Models\Setting::read('business_name'));

        // Jam tutup 18.00 -> jadwal 19.00 ditolak, memakai pengaturan baru.
        $customer = User::factory()->customer()->create();
        $service = Service::factory()->create();
        $zone = ShippingZone::factory()->create();
        $this->actingAs($customer)->post('/dashboard/orders', $this->orderPayload($service, $zone, null, [
            'pickup_schedule' => now()->addDay()->setTime(19, 0)->format('Y-m-d H:i'),
        ]))->assertSessionHasErrors('pickup_schedule');

        // Validasi: jam tutup harus setelah jam buka.
        $payload['ops_close_hour'] = '5';
        $this->actingAs($admin)->put('/admin/settings', $payload)->assertSessionHasErrors('ops_close_hour');
    }

    public function test_customer_address_crud_with_map_coordinates_and_ownership(): void
    {
        $owner = User::factory()->customer()->create();
        $intruder = User::factory()->customer()->create();

        $this->actingAs($owner)->post('/dashboard/alamat', [
            'label' => 'Rumah', 'address' => 'Jalan Raya Telang Gang Ebhu No 32, Telang', 'latitude' => -7.25, 'longitude' => 112.75,
        ])->assertRedirectContains('/dashboard/orders/create');
        $address = $owner->addresses()->firstOrFail();
        $this->assertTrue($address->is_default);   // alamat pertama otomatis utama

        $this->post('/dashboard/alamat', ['label' => 'Kantor', 'address' => 'Jalan Raya Telang Timur Gang Al-Masduqie No. 115, Telang'])
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->actingAs($intruder)->get("/dashboard/alamat/{$address->id}/edit")->assertNotFound();
        $this->delete("/dashboard/alamat/{$address->id}")->assertNotFound();

        $this->actingAs($owner)->delete("/dashboard/alamat/{$address->id}")->assertRedirect();
        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_admin_crud_services_and_zones(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/services', ['name' => 'Dry Clean', 'unit' => 'pcs', 'price' => 40000, 'estimated_hours' => 48, 'is_active' => 1])
            ->assertRedirect('/admin/services');
        $service = Service::where('name', 'Dry Clean')->firstOrFail();

        $this->actingAs($admin)->put("/admin/services/{$service->id}", ['name' => 'Dry Clean', 'unit' => 'pcs', 'price' => 45000, 'estimated_hours' => 48])
            ->assertRedirect();
        $this->assertSame(45000, $service->fresh()->price);
        $this->assertFalse($service->fresh()->is_active);     // checkbox tidak dicentang

        $this->actingAs($admin)->post('/admin/services', ['name' => 'Dry Clean', 'unit' => 'pcs', 'price' => 10, 'estimated_hours' => 0])
            ->assertSessionHasErrors(['name', 'price', 'estimated_hours']);

        $this->actingAs($admin)->delete("/admin/services/{$service->id}")->assertRedirect();
        $this->assertDatabaseMissing('services', ['id' => $service->id]);

        $this->actingAs($admin)->post('/admin/zones', ['name' => 'Zona Baru', 'fee' => 20000, 'is_active' => 1])->assertRedirect('/admin/zones');
        $this->assertDatabaseHas('shipping_zones', ['name' => 'Zona Baru', 'fee' => 20000]);
    }

    public function test_services_used_by_orders_are_deactivated_not_deleted(): void
    {
        [$admin] = $this->makeData();
        $used = OrderItem::firstOrFail()->service;

        $this->actingAs($admin)->delete("/admin/services/{$used->id}")->assertRedirect();
        $this->assertDatabaseHas('services', ['id' => $used->id, 'is_active' => false]);
    }

    public function test_report_filter_and_export(): void
    {
        [$admin] = $this->makeData();

        $this->actingAs($admin)->get('/admin/reports?from=2026-11-10&to=2026-11-01')->assertSessionHasErrors('to');
        $csv = $this->actingAs($admin)->get('/admin/reports/export?status=completed')->assertOk()->streamedContent();
        $this->assertStringContainsString('Kode,Tanggal', $csv);
        $this->assertSame(Order::where('status', 'completed')->count() + 1, count(array_filter(explode("\n", trim($csv)))));
    }
}
