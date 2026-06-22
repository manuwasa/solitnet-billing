<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces the legacy flat-file router config (include/config.php).
 * Each row is one MikroTik "session" the panel can connect to.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->string('session_name', 100)->unique(); // legacy router_session key
            $table->string('host', 150);                   // ip or hostname
            $table->unsignedInteger('port')->default(8728);
            $table->boolean('ssl')->default(false);
            $table->string('api_user', 100);
            $table->text('api_password');                  // Laravel-encrypted at rest
            $table->string('hotspot_name', 150)->nullable();
            $table->string('dns_name', 150)->nullable();
            $table->string('currency', 10)->default('Rp');
            $table->unsignedInteger('auto_reload')->default(10);
            $table->string('interface', 100)->nullable();
            $table->string('idle_timeout', 20)->nullable();
            $table->boolean('live_report')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routers');
    }
};
