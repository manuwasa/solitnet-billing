<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors the legacy `payment_customers` table (db/schema.sql) exactly so the
 * ported billing services and the legacy import keep working unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_customers', function (Blueprint $table) {
            $table->id();
            $table->string('router_session', 100);
            $table->string('ppp_username', 100);
            $table->string('phone', 20);
            $table->string('active_profile', 100)->default('');
            $table->string('isolir_profile', 100)->default('');
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['router_session', 'ppp_username'], 'uniq_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_customers');
    }
};
