<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CourierRegisterRequest;
use App\Models\User;
use App\Notifications\GenericAlert;
use App\Services\CourierOnboarding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Pendaftaran akun kurir sesuai SOP: data & dokumen lengkap -> status "Menunggu Verifikasi" (akun belum aktif)
 * -> admin memeriksa dan menyetujui/menolak.
 */
class CourierRegistrationController extends Controller
{
    public function create()
    {
        return view('auth.register-courier', ['sop' => config('washgo.courier_sop')]);
    }

    public function store(CourierRegisterRequest $request, CourierOnboarding $onboarding): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $onboarding) {
            $user = new User($request->safe()->only(['name', 'email', 'phone', 'address', 'password', 'vehicle_type', 'plate_number']));
            $user->role = Role::Courier;     // registrasi kurir SELALU role kurir
            $user->is_active = false;        // aktif hanya setelah diverifikasi admin
            $user->save();

            $onboarding->storeProfile($user, $request);

            return $user;
        });

        // Beri tahu semua admin aktif lewat ikon lonceng.
        User::query()->where('role', Role::Admin->value)->where('is_active', true)->get()->each(
            fn (User $admin) => $admin->notify(new GenericAlert(
                'Pendaftaran kurir baru',
                "{$user->name} mendaftar sebagai kurir dan menunggu verifikasi dokumen.",
                route('admin.courier-applications.show', $user->courierProfile),
            ))
        );

        return redirect()->route('login')->with('success', 'Pendaftaran kurir diterima. Akun Anda berstatus Menunggu Verifikasi — admin akan memeriksa dokumen dan menghubungi Anda. Anda baru bisa login setelah disetujui.');
    }
}
