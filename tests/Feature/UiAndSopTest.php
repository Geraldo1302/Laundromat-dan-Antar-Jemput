<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\CourierProfile;
use App\Models\Order;
use App\Models\Service;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderWorkflow;
use App\Services\ShippingFeeService;
use App\Support\NavBadges;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UiAndSopTest extends TestCase
{
    use RefreshDatabase;

    private function deliveryOrder(User $customer): Order
    {
        return app(OrderService::class)->create($customer, $this->orderPayload(Service::factory()->create(), ShippingZone::factory()->create()));
    }

    public function test_dashboard_button_on_landing_is_customer_only(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->customer()->create())->get('/')->assertOk()->assertSee('href="'.route('customer.dashboard').'"', false);

        foreach (['admin', 'staff', 'courier'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())->get('/')->assertOk()
                ->assertDontSee('href="'.route('customer.dashboard').'"', false)->assertSee('Keluar');
        }
    }

    public function test_login_sets_welcome_animation_for_every_role(): void
    {
        foreach (['admin', 'staff', 'courier', 'customer'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHas('welcome', true);
            $this->get(route($user->role->homeRoute()))->assertOk()->assertSee('Selamat datang di WashGo');
            $this->post('/logout');
        }
    }

    public function test_saving_address_returns_to_order_form_with_address_selected(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->actingAs($customer)->post('/dashboard/alamat', [
            'label' => 'Rumah', 'address' => 'Jalan Raya Telang No. 1, Bangkalan', 'latitude' => $this->pointAtKm(2.0)['lat'], 'longitude' => $this->pointAtKm(2.0)['lng'],
        ]);

        $address = Address::firstOrFail();
        $response->assertRedirect(route('customer.orders.create', ['address' => $address->id]));
        $this->get(route('customer.orders.create', ['address' => $address->id]))->assertOk()->assertSee('Alamat tersimpan');
    }

    public function test_distance_over_12_km_shows_extra_km_note(): void
    {
        $s = app(ShippingFeeService::class);
        $outlet = $s->outlet();
        $far = $s->forDistance(14.2);

        $this->assertSame(3, $far['extra_km']);
        $this->assertSame(6000, $far['extra_fee']);
        $this->assertSame(0, $s->forDistance(10.0)['extra_km']);

        $customer = User::factory()->customer()->create();
        $address = new Address(['label' => 'Jauh', 'address' => 'Jalan jauh sekali No. 9, Bangkalan', 'latitude' => $outlet['lat'] + 0.13, 'longitude' => $outlet['lng']]);   // ±14,5 km
        $address->user_id = $customer->id;
        $address->save();

        $this->actingAs($customer)->get('/dashboard/alamat')->assertOk()->assertSee('Melebihi 12 km');
        $this->get('/dashboard/alamat/baru')->assertOk()->assertSee('extraText', false);
    }

    public function test_nav_badges_for_staff_admin_and_courier(): void
    {
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $courier = User::factory()->courier()->create();
        $order = $this->deliveryOrder($customer);

        $this->assertSame(1, NavBadges::for($staff)['staff.queue:new']);
        $this->assertSame(1, NavBadges::for($admin)['admin.assignments.index']);

        app(OrderWorkflow::class)->assignCourier($order, $courier, 'pickup', $admin);
        app(OrderWorkflow::class)->confirm($order, $staff);
        $this->assertSame(0, NavBadges::for($admin)['admin.assignments.index']);   // jemput sudah ditugaskan
        $this->assertSame(1, NavBadges::for($courier)['courier.dashboard:pickup']);

        // Badge tampil di sidebar kurir; untuk admin perlu ada pesanan baru yang belum diproses.
        $this->actingAs($courier)->get('/courier')->assertOk()->assertSee('wg-badge', false);
        $this->deliveryOrder($customer);
        $this->assertSame(1, NavBadges::for($admin)['admin.assignments.index']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('wg-badge', false);

        // Penugasan & pesanan baru memberi notifikasi (lonceng) ke kurir/staff
        $this->assertSame('Tugas penjemputan baru', $courier->notifications()->first()->data['title']);
        $this->assertTrue($staff->notifications()->get()->pluck('data.title')->contains('Pesanan baru'));
    }

    public function test_delivery_proof_photo_is_private(): void
    {
        Storage::fake('local');
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $courier = User::factory()->courier()->create();
        $workflow = app(OrderWorkflow::class);

        $order = $this->deliveryOrder($customer);
        $workflow->assignCourier($order, $courier, 'pickup', $admin);
        $workflow->confirm($order, $staff);
        $workflow->confirmPickedUp($order, $courier);
        $workflow->weigh($order, [$order->items()->firstOrFail()->id => 2], $staff);
        $workflow->markPaid($order, $staff);
        foreach (range(1, 3) as $_) {
            $workflow->advance($order, $staff);
        }
        $workflow->assignCourier($order, $courier, 'delivery', $admin);
        $workflow->handover($order, $staff);
        $workflow->confirmDelivered($order, $courier, UploadedFile::fake()->image('terima.png'));

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);

        foreach ([$customer, $admin, $staff, $courier] as $user) {
            $this->actingAs($user)->get(route('delivery-proof.show', $order))->assertOk();
        }
        $this->actingAs(User::factory()->customer()->create())->get(route('delivery-proof.show', $order))->assertForbidden();
        $this->actingAs(User::factory()->courier()->create())->get(route('delivery-proof.show', $order))->assertForbidden();

        // Customer melihat fotonya di detail pesanan
        $this->actingAs($customer)->get(route('customer.orders.show', $order))->assertOk()->assertSee('Bukti penerimaan cucian');
    }

    public function test_courier_sop_page_and_expired_sim_blocks_tasks(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $courier = User::factory()->courier()->create();

        // Belum ada data SOP -> banner & form
        $this->actingAs($courier)->get('/courier')->assertOk()->assertSee('Lengkapi data SOP kurir');
        $this->get('/courier/sop')->assertOk()->assertSee('Lengkapi data SOP');

        $img = fn ($n) => UploadedFile::fake()->image($n, 600, 400)->size(200);
        $this->post('/courier/sop', [
            'birth_date' => now()->subYears(25)->toDateString(), 'nik' => '3528010101000009', 'vehicle_type' => 'Motor', 'plate_number' => 'M 1234 AB',
            'sim_number' => '123456789012', 'sim_expires_at' => now()->addYear()->toDateString(),
            'emergency_name' => 'Ibu Kurir', 'emergency_phone' => '081234567899', 'emergency_relation' => 'Orang tua',
            'ktp_photo' => $img('a.jpg'), 'selfie_photo' => $img('b.jpg'), 'sim_photo' => $img('c.jpg'), 'stnk_photo' => $img('d.jpg'), 'agree_sop' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect('/courier/sop');

        $profile = $courier->courierProfile()->firstOrFail();
        $this->assertSame(CourierProfile::PENDING, $profile->status);
        $this->assertSame(1, $admin->notifications()->count());
        $this->get('/courier/sop')->assertOk()->assertSee('Menunggu Verifikasi');

        // SIM kedaluwarsa -> tugas ditolak sesuai SOP
        $profile->forceFill(['sim_expires_at' => now()->subDay()])->save();
        $customer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $order = $this->deliveryOrder($customer);
        app(OrderWorkflow::class)->assignCourier($order, $courier, 'pickup', $admin);
        app(OrderWorkflow::class)->confirm($order, $staff);

        $this->actingAs($courier)->post(route('courier.orders.picked-up', $order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::PendingPickup, $order->fresh()->status);
        $this->get('/courier')->assertSee('SIM Anda kedaluwarsa');
    }

    public function test_confirm_dialog_and_toast_markup_are_rendered(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($admin)->get('/admin/customers')->assertOk()->assertSee('data-confirm=', false)->assertSee('$store.confirm', false);
        $this->get('/admin')->assertOk();
        $this->actingAs($admin)->withSession(['success' => 'Tersimpan!'])->get('/admin')->assertOk()->assertSee('wg-toast', false)->assertSee('Tersimpan!');
    }
}
