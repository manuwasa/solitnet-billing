<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Defense-in-depth: include tenant_id in the payment_customers uniqueness.
 * It was already effectively unique because router_session holds a global router id,
 * but pinning tenant_id makes it correct even if router_session is ever reused.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_customers', function (Blueprint $t) {
            $t->dropUnique('uniq_user');
            $t->unique(['tenant_id', 'router_session', 'ppp_username'], 'uniq_user_tenant');
        });
    }

    public function down(): void
    {
        Schema::table('payment_customers', function (Blueprint $t) {
            $t->dropUnique('uniq_user_tenant');
            $t->unique(['router_session', 'ppp_username'], 'uniq_user');
        });
    }
};
