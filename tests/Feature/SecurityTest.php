<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** MODUL VI — Keamanan & otorisasi (IDOR, header, XSS, CSV injection, CSRF). */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $customer): Order
    {
        return app(OrderService::class)->create($customer, $this->orderPayload(
            Service::factory()->create(), ShippingZone::factory()->create()
        ));
    }

    public function test_customer_cannot_view_cancel_or_get_nota_of_others_order(): void
    {
        $owner = User::factory()->customer()->create();
        $intruder = User::factory()->customer()->create();
        $order = $this->makeOrder($owner);

        $this->actingAs($intruder)->get(route('customer.orders.show', $order))->assertForbidden();
        $this->actingAs($intruder)->get(route('customer.orders.nota', $order))->assertForbidden();
        $this->actingAs($intruder)->post(route('customer.orders.cancel', $order))->assertForbidden();

        $this->actingAs($owner)->get(route('customer.orders.show', $order))->assertOk()->assertSee($order->order_code);
    }

    public function test_nota_is_only_available_after_weighing(): void
    {
        $owner = User::factory()->customer()->create();
        $order = $this->makeOrder($owner);

        $this->actingAs($owner)->get(route('customer.orders.nota', $order))->assertForbidden();
    }

    public function test_nota_requires_paid_status(): void
    {
        $owner = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $order = $this->makeOrder($owner);
        $workflow = app(\App\Services\OrderWorkflow::class);

        $admin = User::factory()->admin()->create();
        $courier = User::factory()->courier()->create();
        $workflow->assignCourier($order, $courier, 'pickup', $admin);
        $workflow->confirm($order, $staff);
        $workflow->confirmPickedUp($order, $courier);
        $item = $order->items()->first();
        $workflow->weigh($order, [$item->id => 3], $staff);

        // Sudah ditimbang tetapi belum lunas -> nota ditolak (pelanggan maupun petugas).
        $this->actingAs($owner)->get(route('customer.orders.nota', $order))->assertForbidden();
        $this->actingAs($staff)->get(route('staff.orders.nota', $order))->assertForbidden();

        $workflow->markPaid($order, $staff);

        $this->actingAs($owner)->get(route('customer.orders.nota', $order))->assertOk()->assertSee('NOTA DIGITAL');
        $this->actingAs($staff)->get(route('staff.orders.nota', $order))->assertOk();
    }

    public function test_courier_cannot_view_orders_not_assigned_to_them(): void
    {
        $owner = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $mine = User::factory()->courier()->create();
        $other = User::factory()->courier()->create();
        $order = $this->makeOrder($owner);
        app(\App\Services\OrderWorkflow::class)->assignCourier($order, $mine, 'pickup', $admin);

        $this->assertTrue($mine->can('view', $order->fresh()));
        $this->assertFalse($other->can('view', $order->fresh()));
        $this->assertFalse($mine->can('operate', $order->fresh()));   // kurir bukan operator outlet
        $this->actingAs($other)->post(route('courier.orders.picked-up', $order))->assertForbidden();
    }

    public function test_customer_cannot_upload_payment_proof_for_others_order(): void
    {
        $owner = User::factory()->customer()->create();
        $intruder = User::factory()->customer()->create();
        $order = $this->makeOrder($owner);

        $this->actingAs($intruder)->post(route('customer.orders.payment-proof', $order), ['payment_method' => 'cod'])->assertForbidden();
        $this->actingAs($intruder)->post(route('customer.orders.review', $order), ['rating' => 5])->assertForbidden();
    }

    public function test_security_headers_present(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_user_input_is_escaped_in_blade(): void
    {
        $owner = User::factory()->customer()->create(['name' => '<script>alert(1)</script>']);
        $order = app(OrderService::class)->create($owner, $this->orderPayload(
            Service::factory()->create(), ShippingZone::factory()->create(), null,
            ['pickup_address' => '<img src=x onerror=alert(1)> Jalan Panjang 1', 'notes' => '<script>evil()</script>']
        ));

        $this->actingAs($owner)->get(route('customer.orders.show', $order))
            ->assertDontSee('<img src=x', false)
            ->assertDontSee('<script>evil()', false)
            ->assertSee('&lt;img src=x', false);
    }

    public function test_forms_carry_csrf_token_and_csrf_middleware_is_active(): void
    {
        // (Verifikasi CSRF otomatis dilewati di lingkungan test, jadi kita pastikan form memuat token
        // dan route POST berada dalam grup middleware "web" yang memuat VerifyCsrfToken.)
        $this->get('/login')->assertSee('name="_token"', false);
        $this->get('/register/pelanggan')->assertSee('name="_token"', false);
        $this->get('/register/kurir')->assertSee('name="_token"', false);

        $middleware = app('router')->getRoutes()->getByName('logout')->gatherMiddleware();
        $this->assertContains('web', array_map(fn ($m) => is_string($m) ? $m : '', $middleware));
    }

    public function test_csv_export_neutralizes_formula_injection(): void
    {
        $admin = User::factory()->admin()->create();
        $evil = User::factory()->customer()->create(['name' => '=HYPERLINK("http://evil")']);
        $this->makeOrder($evil);

        $csv = $this->actingAs($admin)->get(route('admin.reports.export'))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_quick_track_hides_sensitive_data(): void
    {
        $owner = User::factory()->customer()->create(['name' => 'Rahasia Pribadi']);
        $order = $this->makeOrder($owner);

        $this->get('/track?code='.$order->order_code)
            ->assertOk()->assertSee($order->order_code)->assertSee('Menunggu Konfirmasi')
            ->assertDontSee('Rahasia Pribadi')->assertDontSee('Jl. Contoh Raya');

        $this->get('/track?code=WSH-00000000-999')->assertOk()->assertSee('Pesanan tidak ditemukan');
        $this->get('/track?code='.urlencode("'; DROP TABLE orders;--"))->assertSessionHasErrors('code');
    }

    public function test_passwords_are_hashed_and_hidden(): void
    {
        $user = User::factory()->customer()->create();
        $this->assertNotSame('password', $user->password);
        $this->assertArrayNotHasKey('password', $user->toArray());
    }
}
