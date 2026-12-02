<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;

/** MODUL V — Akun Admin & Staff. */
class UserController extends ManagedUserController
{
    protected function roles(): array
    {
        return [Role::Admin, Role::Staff];
    }

    protected function prefix(): string
    {
        return 'admin.users';
    }

    protected function copy(): array
    {
        return [
            'title' => 'Akun Admin & Staff',
            'subtitle' => 'Buat akun admin/staff, ubah role, atau nonaktifkan akun.',
            'add' => '+ Tambah Akun',
            'noun' => 'Akun',
        ];
    }
}
