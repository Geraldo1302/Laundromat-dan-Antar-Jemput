<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ongkir kini berdasarkan jarak peta: simpan jarak & nama zona sebagai snapshot pesanan.
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('distance_km', 6, 1)->nullable();
            $table->string('shipping_zone_label', 60)->nullable();
        });

        // Layanan "Cuci Sepatu" dihapus. Bila sudah pernah dipesan, cukup dinonaktifkan agar riwayat tetap utuh.
        $shoe = DB::table('services')->where('name', 'like', '%sepatu%')->pluck('id');
        foreach ($shoe as $id) {
            if (DB::table('order_items')->where('service_id', $id)->exists()) {
                DB::table('services')->where('id', $id)->update(['is_active' => false]);
            } else {
                DB::table('services')->where('id', $id)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['distance_km', 'shipping_zone_label']);
        });
    }
};
