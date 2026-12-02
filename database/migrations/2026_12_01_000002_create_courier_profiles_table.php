<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data verifikasi kurir sesuai SOP: identitas, SIM, kendaraan, kontak darurat, dokumen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('nik');                          // terenkripsi (cast "encrypted")
            $table->string('nik_hash', 64)->unique();     // HMAC untuk cek NIK ganda tanpa membuka enkripsi
            $table->date('birth_date');
            $table->text('sim_number');                   // terenkripsi
            $table->date('sim_expires_at');
            $table->string('emergency_name', 100);
            $table->string('emergency_phone', 20);
            $table->string('emergency_relation', 30);
            // Dokumen disimpan di disk privat (bukan public).
            $table->string('ktp_photo');
            $table->string('selfie_photo');
            $table->string('sim_photo');
            $table->string('stnk_photo');
            $table->string('status', 20)->default('pending');   // pending | approved | rejected
            $table->string('rejection_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('sop_agreed_at');
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_profiles');
    }
};
