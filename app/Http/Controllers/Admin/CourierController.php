<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Models\CourierProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Data Petugas Kurir (akun + kendaraan). */
class CourierController extends ManagedUserController
{
    protected function roles(): array
    {
        return [Role::Courier];
    }

    protected function prefix(): string
    {
        return 'admin.couriers';
    }

    protected function copy(): array
    {
        return [
            'title' => 'Data Petugas Kurir',
            'subtitle' => 'Kelola akun kurir, kendaraan, dan status aktif. Penugasan dilakukan di menu Penugasan Kurir.',
            'add' => '+ Tambah Kurir',
            'noun' => 'Kurir',
        ];
    }

    /** Detail kurir lengkap sesuai SOP: akun, identitas, SIM, kendaraan, kontak darurat, dokumen, dan kinerja tugas. */
    public function show(User $user)
    {
        $this->guard($user);
        Gate::authorize('manage', User::class);

        $user->load(['courierProfile.reviewer'])->loadCount(['pickupTasks', 'deliveryTasks']);

        $tasks = Order::query()
            ->where(fn ($q) => $q->where('pickup_courier_id', $user->id)->orWhere('delivery_courier_id', $user->id))
            ->with('customer:id,name')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.couriers.show', [
            'courier' => $user,
            'profile' => $user->courierProfile,
            'documents' => CourierProfile::DOCUMENTS,
            'tasks' => $tasks,
        ]);
    }
}
