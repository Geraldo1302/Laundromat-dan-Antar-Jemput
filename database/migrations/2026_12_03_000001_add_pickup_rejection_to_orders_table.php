<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catatan penolakan tugas penjemputan oleh kurir (alasan wajib; admin menugaskan ulang). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('pickup_rejection_note')->nullable();
            $table->timestamp('pickup_rejected_at')->nullable();
            $table->foreignId('pickup_rejected_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_rejected_by');
            $table->dropColumn(['pickup_rejection_note', 'pickup_rejected_at']);
        });
    }
};
