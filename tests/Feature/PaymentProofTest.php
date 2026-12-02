<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Service;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pembayaran QRIS, unggah bukti, tampil ke staff, dan notifikasi otomatis. */
class PaymentProofTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->customer = User::factory()->customer()->create();
        $this->staff = User::factory()->staff()->create();
        $this->admin = User::factory()->admin()->create();
    }

    /** Pesanan dropoff yang sudah ditimbang (siap dibayar). */
    private function weighedOrder(string $method = 'qris'): Order
    {
        $kg = Service::factory()->create(['price' => 7000]);
        $order = app(OrderService::class)->create($this->customer, [
            'service_type' => 'dropoff', 'pickup_schedule' => now()->addDay()->setTime(10, 0),
            'payment_method' => $method, 'items' => [['service_id' => $kg->id]],
        ]);
        $workflow = app(OrderWorkflow::class);
        $workflow->confirm($order, $this->staff);
        $workflow->receiveAtOutlet($order, $this->staff);
        $workflow->weigh($order, [$order->items()->firstOrFail()->id => 2], $this->staff);

        return $order->fresh();
    }

    public function test_qris_payment_page_shows_dana_number_and_qris_image(): void
    {
        $created = null;
        $existing = Setting::qrisUrl();
        if (! $existing) {
            $created = public_path('images/qris-washgo.png');
            @mkdir(dirname($created), 0777, true);
            file_put_contents($created, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        }

        try {
            $order = $this->weighedOrder('qris');
            $dana = Setting::read('payment_dana_number');

            $this->actingAs($this->customer)->get(route('customer.orders.payment-page', $order))
                ->assertOk()->assertSee($dana)->assertSee('alt="QRIS', false)->assertSee('images/qris-washgo', false);

            // Detail pesanan & halaman riwayat pembayaran juga menampilkan QRIS + DANA.
            $this->get(route('customer.orders.show', $order))->assertOk()->assertSee($dana)->assertSee('images/qris-washgo', false);
            $this->get(route('customer.payments.index'))->assertOk()->assertSee($dana);
        } finally {
            if ($created) {
                @unlink($created);
            }
        }
    }

    public function test_proof_upload_from_order_detail_without_method_field_is_saved_and_staff_notified(): void
    {
        $order = $this->weighedOrder('qris');

        // Form lama tidak mengirim payment_method: harus tetap diterima (memakai metode pesanan).
        $this->actingAs($this->customer)
            ->post(route('customer.orders.payment-proof', $order), ['payment_proof' => UploadedFile::fake()->image('bukti.png', 400, 600)->size(300)])
            ->assertSessionHasNoErrors()->assertRedirect();

        $order->refresh();
        $this->assertSame(PaymentStatus::PendingVerification, $order->payment_status);
        $this->assertNotNull($order->payment_proof);
        Storage::disk('public')->assertExists($order->payment_proof);

        // Sistem mengirim notifikasi ke semua staff aktif; bukan ke admin maupun pelanggan.
        $proofAlerts = fn (User $u) => $u->notifications()->get()->filter(fn ($n) => ($n->data['title'] ?? '') === 'Bukti pembayaran baru');
        $this->assertSame(1, $proofAlerts($this->staff)->count());
        $this->assertSame(0, $proofAlerts($this->admin)->count());
        $this->assertSame(0, $proofAlerts($this->customer)->count());
        $this->assertStringContainsString($order->order_code, $proofAlerts($this->staff)->first()->data['message']);

        // Staff melihat banner + bukti terbaca lewat route aman (tanpa storage:link).
        $this->actingAs($this->staff)->get(route('staff.queue', ['tab' => 'outlet']))
            ->assertOk()->assertSee('bukti pembayaran', false)->assertSee(route('payment-proof.show', $order), false);
        $this->get(route('payment-proof.show', $order))->assertOk()->assertHeader('Content-Type', 'image/png');

        // Klik notifikasi -> ditandai dibaca & diarahkan.
        $alert = $proofAlerts($this->staff)->first();
        $this->get(route('notifications.read', $alert->id))->assertRedirect();
        $this->assertNotNull($alert->fresh()->read_at);
    }

    public function test_proof_file_is_private_to_owner_staff_and_admin(): void
    {
        $order = $this->weighedOrder('transfer');
        $this->actingAs($this->customer)->post(route('customer.orders.payment-proof', $order), [
            'payment_method' => 'transfer', 'payment_bank' => 'bri', 'payment_proof' => UploadedFile::fake()->image('b.jpg'),
        ])->assertSessionHasNoErrors();

        $this->get(route('payment-proof.show', $order))->assertOk();
        $this->actingAs($this->admin)->get(route('payment-proof.show', $order))->assertOk();
        $this->actingAs(User::factory()->customer()->create())->get(route('payment-proof.show', $order))->assertForbidden();
        $this->actingAs(User::factory()->courier()->create())->get(route('payment-proof.show', $order))->assertForbidden();
        auth()->logout();
        $this->get(route('payment-proof.show', $order))->assertRedirect(route('login'));
    }

    public function test_upload_validation_rejects_bad_files_and_missing_fields(): void
    {
        $order = $this->weighedOrder('transfer');
        $url = route('customer.orders.payment-proof', $order);
        $this->actingAs($this->customer);

        $this->post($url, ['payment_method' => 'qris'])->assertSessionHasErrors('payment_proof');
        $this->post($url, ['payment_method' => 'qris', 'payment_proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')])->assertSessionHasErrors('payment_proof');
        $this->post($url, ['payment_method' => 'qris', 'payment_proof' => UploadedFile::fake()->image('besar.png')->size(3000)])->assertSessionHasErrors('payment_proof');
        $this->post($url, ['payment_method' => 'bitcoin', 'payment_proof' => UploadedFile::fake()->image('a.png')])->assertSessionHasErrors('payment_method');
        // Transfer wajib memilih bank
        $this->post($url, ['payment_method' => 'transfer', 'payment_proof' => UploadedFile::fake()->image('a.png')])->assertSessionHasErrors('payment_bank');

        $this->assertNull($order->fresh()->payment_proof);
    }

    public function test_proof_cannot_be_uploaded_before_weighing_or_after_paid_or_by_other_customer(): void
    {
        $kg = Service::factory()->create();
        $early = app(OrderService::class)->create($this->customer, [
            'service_type' => 'dropoff', 'pickup_schedule' => now()->addDay()->setTime(10, 0),
            'payment_method' => 'qris', 'items' => [['service_id' => $kg->id]],
        ]);
        $file = fn () => UploadedFile::fake()->image('a.png');

        $this->actingAs($this->customer)->post(route('customer.orders.payment-proof', $early), ['payment_method' => 'qris', 'payment_proof' => $file()])
            ->assertSessionHas('error');

        $order = $this->weighedOrder();
        $this->actingAs(User::factory()->customer()->create())
            ->post(route('customer.orders.payment-proof', $order), ['payment_method' => 'qris', 'payment_proof' => $file()])->assertForbidden();

        app(OrderWorkflow::class)->markPaid($order, $this->staff);
        $this->actingAs($this->customer)->post(route('customer.orders.payment-proof', $order), ['payment_method' => 'qris', 'payment_proof' => $file()])
            ->assertSessionHas('error');
    }

    public function test_approve_and_reject_notify_the_customer(): void
    {
        $order = $this->weighedOrder();
        $this->actingAs($this->customer)->post(route('customer.orders.payment-proof', $order), ['payment_proof' => UploadedFile::fake()->image('a.png')]);

        $this->actingAs($this->staff)->patch(route('staff.orders.payment.reject', $order), ['payment_rejection_note' => 'Nominal tidak sesuai'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Rejected, $order->fresh()->payment_status);
        $this->assertContains('Bukti pembayaran ditolak', $this->customer->notifications()->get()->pluck('data.title')->all());

        $this->actingAs($this->customer)->post(route('customer.orders.payment-proof', $order), ['payment_proof' => UploadedFile::fake()->image('b.png')]);
        $this->actingAs($this->staff)->patch(route('staff.orders.payment.approve', $order))->assertSessionHasNoErrors();
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertContains('Pembayaran berhasil', $this->customer->notifications()->get()->pluck('data.title')->all());
        $this->assertSame(OrderStatus::Weighed, $order->fresh()->status);
    }

    public function test_admin_cannot_confirm_or_reject_payment(): void
    {
        $order = $this->weighedOrder();
        $this->actingAs($this->customer)->post(route('customer.orders.payment-proof', $order), ['payment_proof' => UploadedFile::fake()->image('a.png')]);

        $this->actingAs($this->admin)->patch(route('staff.orders.payment.approve', $order))->assertForbidden();
        $this->actingAs($this->admin)->patch(route('staff.orders.payment.reject', $order), ['payment_rejection_note' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->post(route('staff.orders.pay', $order))->assertForbidden();
        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_confirmation_requires_uploaded_proof_and_notifies_customer(): void
    {
        $order = $this->weighedOrder();

        // Tanpa bukti dari pelanggan, staff tidak bisa konfirmasi lunas.
        $this->actingAs($this->staff)->post(route('staff.orders.pay', $order))->assertSessionHas('error');
        $this->assertFalse($order->fresh()->isPaid());

        $this->actingAs($this->customer)->post(route('customer.orders.payment-proof', $order), ['payment_proof' => UploadedFile::fake()->image('a.png')]);
        $this->actingAs($this->staff)->post(route('staff.orders.pay', $order))->assertSessionHasNoErrors();
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertContains('Pembayaran berhasil', $this->customer->notifications()->get()->pluck('data.title')->all());
    }
}
