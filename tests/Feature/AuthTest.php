<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** MODUL V — Autentikasi */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_customer_even_if_role_is_tampered(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pelanggan Baru',
            'email' => 'baru@example.com',
            'phone' => '081234298880',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin',
            'is_active' => 0,
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        $user = User::where('email', 'baru@example.com')->firstOrFail();

        $this->assertSame(Role::Customer, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_validates_phone_format(): void
    {
        $this->post('/register', [
            'name' => 'X Y Z',
            'email' => 'a@b.co',
            'phone' => '12345',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('phone');
    }

    public function test_login_redirects_by_role(): void
    {
        foreach ([
            ['admin', 'admin.dashboard'],
            ['staff', 'staff.queue'],
            ['courier', 'courier.dashboard'],
            ['customer', 'customer.dashboard'],
        ] as [$state, $route]) {
            $user = User::factory()->{$state}()->create();

            $this->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($route));

            $this->post('/logout');
        }
    }

    public function test_wrong_password_and_inactive_account_cannot_login(): void
    {
        $user = User::factory()->customer()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $inactive = User::factory()->customer()->inactive()->create();

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->customer()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'salah',
            ]);
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertStatus(429);
    }

    public function test_logout_clears_session(): void
    {
        $this->actingAs(User::factory()->customer()->create())
            ->post('/logout')
            ->assertRedirect(route('landing'));

        $this->assertGuest();
    }

    private function courierPayload(array $override = []): array
    {
        $img = fn ($n) => \Illuminate\Http\UploadedFile::fake()
            ->image($n, 600, 400)
            ->size(200);

        return array_merge([
            'name' => 'Ilham Kurir Baru',
            'email' => 'ilham.baru@washgo.test',
            'phone' => '085607631849',

            'birth_date' => now()->subYears(25)->toDateString(),
            'address' => 'Jalan Raya Telang No. 43, Telang',

            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',

            'nik' => '3528010101000001',
            'vehicle_type' => 'Motor',
            'plate_number' => 'M 3895 BD',

            'sim_number' => '123456789012',
            'sim_expires_at' => now()->addYears(2)->toDateString(),

            'emergency_name' => 'Ibu Ilham',
            'emergency_phone' => '081234567890',
            'emergency_relation' => 'Orang tua',

            'ktp_photo' => $img('ktp.jpg'),
            'selfie_photo' => $img('selfie.jpg'),
            'sim_photo' => $img('sim.jpg'),
            'stnk_photo' => $img('stnk.jpg'),

            'agree_sop' => '1',
        ], $override);
    }

    public function test_register_page_offers_customer_and_courier_choice(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Akun Pelanggan')
            ->assertSee('Akun Kurir');

        $this->get('/register/pelanggan')
            ->assertOk()
            ->assertSee('Buat akun pelanggan');

        $this->get('/register/kurir')
            ->assertOk()
            ->assertSee('SOP Kurir WashGo')
            ->assertSee('NIK')
            ->assertSee('SIM');
    }

    public function test_courier_registration_creates_pending_inactive_account_with_private_documents(): void
    {
        Storage::fake('supabase');

        $admin = User::factory()->admin()->create();

        $this->post('/register/kurir', $this->courierPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $user = User::where('email', 'ilham.baru@washgo.test')->firstOrFail();

        $this->assertTrue($user->isCourier());
        $this->assertFalse($user->is_active);

        $profile = $user->courierProfile;

        $this->assertSame('pending', $profile->status);
        $this->assertSame('3528010101000001', $profile->nik);

        $this->assertDatabaseMissing('courier_profiles', [
            'nik' => '3528010101000001',
        ]);

        Storage::disk('supabase')->assertExists($profile->ktp_photo);

        $this->assertSame(1, $admin->notifications()->count());

        // Belum bisa login sebelum verifikasi admin.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertSessionHasErrors([
            'email' => 'Akun kurir Anda masih menunggu verifikasi admin. Anda bisa login setelah disetujui.',
        ]);
    }

    public function test_courier_registration_validation_follows_sop(): void
    {
        Storage::fake('supabase');

        $this->withoutMiddleware(
            \Illuminate\Routing\Middleware\ThrottleRequests::class
        );

        $url = '/register/kurir';

        $this->post($url, $this->courierPayload([
            'birth_date' => now()->subYears(17)->toDateString(),
        ]))->assertSessionHasErrors('birth_date');

        $this->post($url, $this->courierPayload([
            'nik' => '12345',
        ]))->assertSessionHasErrors('nik');

        $this->post($url, $this->courierPayload([
            'sim_number' => '123',
        ]))->assertSessionHasErrors('sim_number');

        $this->post($url, $this->courierPayload([
            'sim_expires_at' => now()->addDays(10)->toDateString(),
        ]))->assertSessionHasErrors('sim_expires_at');

        $this->post($url, $this->courierPayload([
            'plate_number' => '123 ABC',
        ]))->assertSessionHasErrors('plate_number');

        $this->post($url, $this->courierPayload([
            'vehicle_type' => 'Pesawat',
        ]))->assertSessionHasErrors('vehicle_type');

        $this->post($url, $this->courierPayload([
            'emergency_phone' => '085607631849',
        ]))->assertSessionHasErrors('emergency_phone');

        $this->post($url, $this->courierPayload([
            'agree_sop' => null,
        ]))->assertSessionHasErrors('agree_sop');

        $this->post($url, $this->courierPayload([
            'ktp_photo' => \Illuminate\Http\UploadedFile::fake()
                ->create('ktp.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('ktp_photo');

        $this->post($url, $this->courierPayload([
            'sim_photo' => \Illuminate\Http\UploadedFile::fake()
                ->image('besar.jpg')
                ->size(3000),
        ]))->assertSessionHasErrors('sim_photo');

        $this->post($url, $this->courierPayload([
            'role' => 'admin',
        ]))->assertSessionHasNoErrors();

        $this->assertTrue(
            User::where('email', 'ilham.baru@washgo.test')
                ->firstOrFail()
                ->isCourier()
        );

        // NIK, plat, dan email tidak boleh ganda.
        $this->post($url, $this->courierPayload([
            'email' => 'lain@washgo.test',
        ]))->assertSessionHasErrors([
            'nik',
            'plate_number',
        ]);
    }

    public function test_admin_verifies_courier_application(): void
    {
        Storage::fake('supabase');

        $admin = User::factory()->admin()->create();

        $this->post('/register/kurir', $this->courierPayload());

        $profile = User::where('email', 'ilham.baru@washgo.test')
            ->firstOrFail()
            ->courierProfile;

        // Hanya admin yang boleh mengakses.
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.courier-applications.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->customer()->create())
            ->get(route('admin.courier-applications.document', [
                $profile,
                'ktp',
            ]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.courier-applications.index'))
            ->assertOk()
            ->assertSee('Ilham Kurir Baru');

        $this->get(route('admin.courier-applications.show', $profile))
            ->assertOk()
            ->assertSee('3528010101000001')
            ->assertSee('M 3895 BD');

        $this->get(route('admin.courier-applications.document', [
            $profile,
            'ktp',
        ]))->assertOk();

        $this->get(route('admin.courier-applications.document', [
            $profile,
            'rahasia',
        ]))->assertNotFound();

        // Penolakan wajib menyertakan alasan.
        $this->post(
            route('admin.courier-applications.reject', $profile),
            []
        )->assertSessionHasErrors('rejection_note');

        $this->post(
            route('admin.courier-applications.reject', $profile),
            ['rejection_note' => 'Foto KTP buram']
        )->assertRedirect();

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'ilham.baru@washgo.test',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        // Setujui pendaftaran -> akun aktif -> bisa login.
        $this->actingAs($admin)
            ->post(route('admin.courier-applications.approve', $profile))
            ->assertRedirect();

        $this->assertTrue($profile->user->fresh()->is_active);
        $this->assertSame('approved', $profile->fresh()->status);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'ilham.baru@washgo.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('courier.dashboard'));
    }
}
