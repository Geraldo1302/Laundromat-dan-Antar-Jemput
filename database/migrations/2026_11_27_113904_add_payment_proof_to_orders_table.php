<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_bank', 20)->nullable()->after('payment_method');
            $table->string('payment_proof')->nullable()->after('payment_bank');
            $table->text('payment_rejection_note')->nullable()->after('payment_proof');
            $table->timestamp('payment_verified_at')->nullable()->after('payment_rejection_note');
            $table->foreignId('payment_verified_by')->nullable()->constrained('users')->nullOnDelete()->after('payment_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_verified_by');
            $table->dropColumn([
                'payment_bank',
                'payment_proof',
                'payment_rejection_note',
                'payment_verified_at',
            ]);
        });
    }
};