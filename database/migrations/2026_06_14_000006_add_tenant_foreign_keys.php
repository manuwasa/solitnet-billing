<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6 hardening: add foreign keys on tenant_id → tenants(id) for every
 * tenant-scoped table. nullOnDelete keeps the (guarded) tenant-delete path safe.
 * Idempotent — skips tables that already have the FK. Run only after confirming
 * zero orphan tenant_id values.
 */
return new class extends Migration
{
    private array $tables = [
        'users', 'routers', 'payment_customers', 'payment_transactions',
        'payment_notification_log', 'payment_settings', 'tickets', 'ticket_replies',
        'inventory_items', 'network_nodes', 'voucher_presets',
        'partners', 'partner_customers', 'partner_commissions',
    ];

    public function up(): void
    {
        // FK hardening is MySQL-only: SQLite (used in tests) cannot ALTER-ADD foreign keys,
        // and tenant isolation is enforced by the global scope regardless of DB-level FKs.
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'tenant_id') || $this->hasForeignKey($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'tenant_id') || ! $this->hasForeignKey($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->dropForeign(['tenant_id']);
            });
        }
    }

    /** MySQL: does this table already have a FK on tenant_id? */
    private function hasForeignKey(string $table): bool
    {
        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', 'tenant_id')
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->exists();
    }
};
