<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MODUL II — pengembangan skema: jenis layanan (antar-jemput / antar sendiri), koordinat peta,
 * penugasan kurir (jemput & antar), serta data kendaraan kurir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('service_type', 20)->default('delivery')->after('order_code');
            $table->decimal('pickup_lat', 10, 7)->nullable()->after('pickup_address');
            $table->decimal('pickup_lng', 10, 7)->nullable()->after('pickup_lat');
            $table->foreignId('pickup_courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('delivery_courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('vehicle_type', 30)->nullable();
            $table->string('plate_number', 15)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['vehicle_type', 'plate_number']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_courier_id');
            $table->dropConstrainedForeignId('delivery_courier_id');
            $table->dropColumn(['service_type', 'pickup_lat', 'pickup_lng', 'picked_up_at', 'delivered_at']);
        });
    }
};
