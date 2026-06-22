<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 (multi-tenant foundation): add a nullable, indexed tenant_id to every
 * tenant-scoped table. NULLABLE on purpose so existing inserts keep working until
 * the BelongsToTenant trait (Phase 2) auto-fills it. Index only — foreign keys are
 * added in Phase 2 after isolation is verified. Purely additive: no behavior change.
 */
return new class extends Migration
{
    private array $tables = [
        'users',
        'routers',
        'payment_customers',
        'payment_transactions',
        'payment_notification_log',
        'payment_settings',
        'tickets',
        'ticket_replies',
        'inventory_items',
        'network_nodes',
        'voucher_presets',
        'partners',
        'partner_customers',
        'partner_commissions',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('tenant_id');
            });
        }
    }
};
