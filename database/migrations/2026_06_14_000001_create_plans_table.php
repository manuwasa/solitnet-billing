<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('billing_period', 12)->default('monthly'); // monthly | yearly
            $table->unsignedInteger('max_routers')->nullable();        // null = unlimited
            $table->unsignedInteger('max_customers')->nullable();      // null = unlimited
            $table->json('features')->nullable();                      // ["whatsapp","payment_gateway",...]
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
