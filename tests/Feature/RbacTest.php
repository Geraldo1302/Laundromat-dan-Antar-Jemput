<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** MODUL V — RBAC: tiap role hanya boleh membuka areanya. */
class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/staff', '/admin', '/admin/users', '/profile'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_access_matrix(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $courier = User::factory()->courier()->create();
        $customer = User::factory()->customer()->create();

        // customer
        $this->actingAs($customer)->get('/dashboard')->assertOk();
        $this->actingAs($customer)->get('/dashboard/alamat')->assertOk();
        $this->actingAs($customer)->get('/dashboard/pembayaran')->assertOk();
        foreach (['/staff', '/admin', '/courier'] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }

        // staff
        $this->actingAs($staff)->get('/staff')->assertOk();
        foreach (['/admin', '/courier', '/dashboard', '/admin/orders', '/admin/settings'] as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
        }

        // courier
        foreach (['/courier', '/courier?tab=delivery', '/courier?tab=history'] as $url) {
            $this->actingAs($courier)->get($url)->assertOk();
        }
        foreach (['/staff', '/admin', '/dashboard', '/admin/assignments'] as $url) {
            $this->actingAs($courier)->get($url)->assertForbidden();
        }

        // admin
        foreach (['/admin', '/staff', '/admin/reports', '/admin/orders', '/admin/assignments', '/admin/customers', '/admin/couriers', '/admin/users', '/admin/settings'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/courier')->assertForbidden();
    }

    public function test_admin_cannot_demote_or_delete_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.users.edit', $admin))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();
    }

    public function test_admin_manages_admin_staff_accounts_and_cannot_assign_other_roles_there(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Staff Baru', 'email' => 'staff-baru@x.test', 'role' => 'staff', 'password' => 'rahasia123', 'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));
        $this->assertTrue(User::where('email', 'staff-baru@x.test')->firstOrFail()->isStaff());

        // Menu akun admin/staff tidak boleh membuat kurir/customer lewat role.
        $this->post(route('admin.users.store'), [
            'name' => 'Kurir Selundupan', 'email' => 'k@x.test', 'role' => 'courier', 'password' => 'rahasia123',
        ])->assertSessionHasErrors('role');

        // Customer tidak bisa diubah lewat menu akun admin/staff (404).
        $customer = User::factory()->customer()->create();
        $this->get(route('admin.users.edit', $customer))->assertNotFound();
    }

    public function test_admin_manages_couriers_with_vehicle_data(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.couriers.store'), [
            'name' => 'Kurir Baru', 'email' => 'kurir-baru@x.test', 'password' => 'rahasia123', 'is_active' => 1,
            'vehicle_type' => 'Motor', 'plate_number' => 'L 5678 CD',
        ])->assertRedirect(route('admin.couriers.index'));

        $courier = User::where('email', 'kurir-baru@x.test')->firstOrFail();
        $this->assertTrue($courier->isCourier());
        $this->assertSame('L 5678 CD', $courier->plate_number);

        $this->put(route('admin.couriers.update', $courier), [
            'name' => 'Kurir Baru', 'email' => 'kurir-baru@x.test', 'vehicle_type' => 'Mobil',
        ])->assertRedirect();
        $this->assertFalse($courier->fresh()->is_active);   // checkbox tidak dicentang
        $this->assertSame('Mobil', $courier->fresh()->vehicle_type);
    }

    public function test_admin_manages_customers(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($admin)->get(route('admin.customers.show', $customer))->assertOk()->assertSee($customer->name);
        $this->put(route('admin.customers.update', $customer), [
            'name' => 'Nama Diubah', 'email' => $customer->email, 'phone' => $customer->phone,
        ])->assertRedirect(route('admin.customers.index'));

        $customer->refresh();
        $this->assertSame('Nama Diubah', $customer->name);
        $this->assertTrue($customer->isCustomer());      // role tetap customer
        $this->assertFalse($customer->is_active);        // dinonaktifkan

        $this->post('/logout');
        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_customer_cannot_escalate_role_through_profile(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->put('/profile', [
            'name' => 'Nama Baru', 'email' => $customer->email, 'phone' => '081234298880', 'role' => 'admin',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($customer->fresh()->isCustomer());
        $this->assertSame('Nama Baru', $customer->fresh()->name);
    }
}
