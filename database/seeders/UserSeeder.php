<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Semua akun demo memakai password: "password" (GANTI di production!). */
    public function run(): void
    {
        $accounts = [
            ['Admin WashGo', 'admin@washgo.test', '081234298880', Role::Admin],
            ['Budi Staff', 'staff@washgo.test', '081200000002', Role::Staff],
            ['Ilham Kurir', 'ilham@washgo.test', '085607631849', Role::Courier],
            ['Cici Kurir', 'cici@washgo.test', '081200000007', Role::Courier],
            ['CS Maulana', 'maulana@washgo.test', '081534760126', Role::Customer],
            ['CS Rara', 'rara@washgo.test', '087832681958', Role::Customer],
            ['CS Geraldo', 'geraldo@washgo.test', '082213014523', Role::Customer],
        ];

        foreach ($accounts as [$name, $email, $phone, $role]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->fill([
                'name' => $name,
                'phone' => $phone,
                'address' => $role === Role::Customer ? 'Jalan Raya Telang No. '.random_int(1, 90).', Telang' : 'Outlet WashGo, Jalan Raya Telang No. 16 Gang 4 Pop Ice, samping Universitas Trunodjoyo Madura, Kec. Kamal, Kabupaten Bangkalan, Jawa Timur 69162',
                'password' => 'password',
            ]);
            if ($role === Role::Courier) {
                $user->vehicle_type = 'Motor';
                $user->plate_number = $email === 'cici@washgo.test' ? 'M 4521 CD' : 'M 3895 BD';
            }
            $user->role = $role;
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();
        }
    }
}
