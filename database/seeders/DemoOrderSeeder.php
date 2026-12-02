<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Hanya membuat alamat contoh (berkoordinat) untuk pelanggan demo; pesanan dibuat lewat aplikasi. */
class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'customer@washgo.test')->first();

        if (! $customer || $customer->addresses()->exists()) {
            return;
        }

        $address = new Address([
            'label' => 'Rumah',
            'address' => 'Jalan Raya Telang, Kamal',
            'latitude' => -7.1650,
            'longitude' => 113.4930,
        ]);
        $address->user_id = $customer->id;
        $address->is_default = true;
        $address->save();
    }
}
