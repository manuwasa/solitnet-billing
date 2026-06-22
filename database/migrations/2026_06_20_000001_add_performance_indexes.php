<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Composite indexes on the hot, fast-growing tables. The single-column tenant_id
 * indexes from the multi-tenant foundation migration don't cover the common
 * (tenant_id, status) / (tenant_id, router_session, ppp_username) lookups used by the
 * dashboard, expiry cron, and getOrCreateTransaction. Purely additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', function (Blueprint $t) {
                $t->index(['tenant_id', 'status'], 'pt_tenant_status_idx');
                $t->index(['tenant_id', 'router_session', 'ppp_username'], 'pt_tenant_service_idx');
                $t->index(['tenant_id', 'status', 'paid_at'], 'pt_tenant_status_paid_idx');
            });
        }

        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $t) {
                $t->index(['tenant_id', 'status'], 'tk_tenant_status_idx');
            });
        }

        if (Schema::hasTable('payment_notification_log')) {
            Schema::table('payment_notification_log', function (Blueprint $t) {
                $t->index(['tenant_id', 'router_session', 'ppp_username', 'sent_at'], 'pnl_tenant_service_sent_idx');
            });
        }

        if (Schema::hasTable('partner_commissions')) {
            Schema::table('partner_commissions', function (Blueprint $t) {
                $t->index('payment_transaction_id', 'pc_txn_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', function (Blueprint $t) {
                $t->dropIndex('pt_tenant_status_idx');
                $t->dropIndex('pt_tenant_service_idx');
                $t->dropIndex('pt_tenant_status_paid_idx');
            });
        }

        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $t) {
                $t->dropIndex('tk_tenant_status_idx');
            });
        }

        if (Schema::hasTable('payment_notification_log')) {
            Schema::table('payment_notification_log', function (Blueprint $t) {
                $t->dropIndex('pnl_tenant_service_sent_idx');
            });
        }

        if (Schema::hasTable('partner_commissions')) {
            Schema::table('partner_commissions', function (Blueprint $t) {
                $t->dropIndex('pc_txn_idx');
            });
        }
    }
};
