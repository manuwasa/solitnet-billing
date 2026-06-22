<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('server')->default('all');
            $table->string('profile');
            $table->unsignedInteger('qty')->default(5);
            $table->string('user_mode', 4)->default('vc');   // up | vc
            $table->unsignedTinyInteger('userl')->default(4);
            $table->string('prefix')->nullable();
            $table->string('char_type', 12)->default('lower');
            $table->string('timelimit', 20)->nullable();
            $table->unsignedBigInteger('datalimit')->nullable();
            $table->unsignedBigInteger('mbgb')->default(1048576);
            $table->string('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_presets');
    }
};
