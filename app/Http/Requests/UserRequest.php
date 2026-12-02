<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * MODUL III/V — Manajemen akun oleh admin. Role yang boleh diisi bergantung pada menu:
 *  admin.users.*     -> admin / staff
 *  admin.customers.* -> customer (role tetap)
 *  admin.couriers.*  -> courier  (role tetap) + data kendaraan
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return list<Role> */
    public function allowedRoles(): array
    {
        $name = (string) $this->route()?->getName();

        return match (true) {
            str_starts_with($name, 'admin.customers.') => [Role::Customer],
            str_starts_with($name, 'admin.couriers.') => [Role::Courier],
            default => [Role::Admin, Role::Staff],
        };
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $allowed = $this->allowedRoles();

        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'regex:'.config('washgo.phone_regex')],
            'address' => ['nullable', 'string', 'max:500'],
            'vehicle_type' => ['nullable', 'string', 'max:30'],
            'plate_number' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z0-9 ]+$/'],
            'role' => count($allowed) === 1
                ? ['nullable']
                : ['required', Rule::in(array_map(fn (Role $r) => $r->value, $allowed))],
            'is_active' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return ['vehicle_type' => 'jenis kendaraan', 'plate_number' => 'plat nomor'];
    }
}
