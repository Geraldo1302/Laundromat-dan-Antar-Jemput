<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * MODUL V — dasar CRUD akun oleh admin. Tiga menu memakai logika yang sama dengan role berbeda:
 * Akun Admin & Staff, Data Customer, Data Petugas Kurir.
 */
abstract class ManagedUserController extends Controller
{
    /** @return list<Role> */
    abstract protected function roles(): array;

    /** Awalan nama route, mis. "admin.customers". */
    abstract protected function prefix(): string;

    /** @return array{title:string, subtitle:string, add:string, noun:string} */
    abstract protected function copy(): array;

    public function index(Request $request)
    {
        $roleValues = array_map(fn (Role $r) => $r->value, $this->roles());

        $query = User::query()
            ->whereIn('role', $roleValues)
            ->withCount('orders')
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
            ->when(Role::tryFrom((string) $request->query('role')), fn ($q, $role) => $q->whereIn('role', in_array($role, $this->roles(), true) ? [$role->value] : $roleValues))
            ->orderBy('name');

        if (in_array(Role::Courier, $this->roles(), true)) {
            $query->with('courierProfile')->withCount(['pickupTasks', 'deliveryTasks']);
        }

        return view('admin.users.index', $this->viewData() + [
            'users' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.users.form', $this->viewData() + [
            'user' => new User(['is_active' => true, 'role' => $this->roles()[0]]),
        ]);
    }

    public function store(UserRequest $request)
    {
        $user = new User($request->safe()->only(['name', 'email', 'phone', 'address', 'password', 'vehicle_type', 'plate_number']));
        $user->role = $this->roleFrom($request);
        $user->is_active = $request->boolean('is_active');
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route($this->prefix().'.index')->with('success', "{$this->copy()['noun']} {$user->name} dibuat.");
    }

    public function edit(User $user)
    {
        $this->guard($user);
        Gate::authorize('modify', $user);

        return view('admin.users.form', $this->viewData() + ['user' => $user]);
    }

    public function update(UserRequest $request, User $user)
    {
        $this->guard($user);
        Gate::authorize('modify', $user);

        $user->fill($request->safe()->only(['name', 'email', 'phone', 'address', 'vehicle_type', 'plate_number']));
        $user->role = $this->roleFrom($request);
        $user->is_active = $request->boolean('is_active');
        if ($request->filled('password')) {
            $user->password = $request->input('password');
        }
        $user->save();

        return redirect()->route($this->prefix().'.index')->with('success', "{$this->copy()['noun']} {$user->name} diperbarui.");
    }

    public function destroy(User $user)
    {
        $this->guard($user);
        Gate::authorize('modify', $user);

        if (Gate::denies('delete', $user)) {
            return back()->with('error', 'Akun yang memiliki riwayat pesanan/tugas tidak bisa dihapus. Nonaktifkan saja.');
        }

        $user->delete();

        return back()->with('success', 'Akun dihapus.');
    }

    // ------------------------------------------------------------------

    protected function viewData(): array
    {
        return [
            'prefix' => $this->prefix(),
            'roles' => $this->roles(),
            'copy' => $this->copy(),
            'isCourierGroup' => in_array(Role::Courier, $this->roles(), true),
            'isCustomerGroup' => in_array(Role::Customer, $this->roles(), true),
        ];
    }

    /** Akun di luar grup menu ini dianggap tidak ada (404), bukan sekadar dilarang. */
    protected function guard(User $user): void
    {
        abort_unless(in_array($user->role, $this->roles(), true), 404);
    }

    protected function roleFrom(UserRequest $request): Role
    {
        return Role::tryFrom((string) $request->validated('role')) ?? $this->roles()[0];
    }
}
