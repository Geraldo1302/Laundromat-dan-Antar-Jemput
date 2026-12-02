<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Data Customer: daftar, detail (alamat, riwayat pesanan, ulasan), edit, nonaktifkan. */
class CustomerController extends ManagedUserController
{
    protected function roles(): array
    {
        return [Role::Customer];
    }

    protected function prefix(): string
    {
        return 'admin.customers';
    }

    protected function copy(): array
    {
        return [
            'title' => 'Data Customer',
            'subtitle' => 'Lihat profil, alamat, dan riwayat pesanan pelanggan. Nonaktifkan akun bila perlu.',
            'add' => '+ Tambah Customer',
            'noun' => 'Customer',
        ];
    }

    public function show(User $user)
    {
        $this->guard($user);
        Gate::authorize('manage', User::class);

        $user->load([
            'addresses',
            'orders' => fn ($q) => $q->with('review')->latest()->limit(15),
        ]);

        return view('admin.customers.show', [
            'customer' => $user,
            'totalSpent' => (int) $user->orders()->where('payment_status', PaymentStatus::Paid->value)->sum('total_price'),
            'ordersCount' => $user->orders()->count(),
        ]);
    }
}
