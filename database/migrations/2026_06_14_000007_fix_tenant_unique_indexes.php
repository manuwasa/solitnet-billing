<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-tenant fix: turn globally-unique columns into per-tenant composite uniques,
 * so two tenants can reuse the same setting key / router name / partner email.
 *
 *   payment_settings.setting_key → (tenant_id, setting_key)
 *   routers.session_name         → (tenant_id, session_name)
 *   partners.email               → (tenant_id, email)
 *
 * Left global on purpose: payment_transactions.order_id/token (webhook lookups,
 * generated unique), payment_customers (router_session already scopes a tenant),
 * users.email (one email = one account platform-wide).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $t) {
            $t->dropUnique('payment_settings_setting_key_unique');
            $t->unique(['tenant_id', 'setting_key']);
        });

        Schema::table('routers', function (Blueprint $t) {
            $t->dropUnique('routers_session_name_unique');
            $t->unique(['tenant_id', 'session_name']);
        });

        Schema::table('partners', function (Blueprint $t) {
            $t->dropUnique('partners_email_unique');
            $t->unique(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'setting_key']);
            $t->unique('setting_key');
        });

        Schema::table('routers', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'session_name']);
            $t->unique('session_name');
        });

        Schema::table('partners', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'email']);
            $t->unique('email');
        });
    }
};
