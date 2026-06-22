<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors the legacy `payment_notification_log` table (db/schema.sql).
 * Used for anti-spam (one expiry reminder per customer per day).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_notification_log', function (Blueprint $table) {
            $table->id();
            $table->string('router_session', 100);
            $table->string('ppp_username', 100);
            $table->string('phone', 20);
            $table->string('type', 50);
            $table->integer('days_before')->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->string('status', 20)->default('sent');
            $table->dateTime('sent_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_notification_log');
    }
};
