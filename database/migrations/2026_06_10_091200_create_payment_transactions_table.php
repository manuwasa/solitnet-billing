<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors the legacy `payment_transactions` table (db/schema.sql).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 100)->unique();
            $table->string('router_session', 100);
            $table->string('ppp_username', 100);
            $table->string('package_name', 100)->default('');
            $table->decimal('amount', 15, 2);
            $table->string('gateway', 20);
            $table->text('payment_url')->nullable();
            $table->string('token', 64)->unique()->nullable();
            $table->enum('status', ['pending', 'paid', 'expired', 'failed'])->default('pending');
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('expired_at')->nullable();
            $table->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
