<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('router_session');
            $table->string('ppp_username');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['partner_id', 'router_session', 'ppp_username']);
            $table->index(['router_session', 'ppp_username']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_customers');
    }
};
