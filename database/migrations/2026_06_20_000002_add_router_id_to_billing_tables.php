<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ARC-26: add a real router_id FK alongside the legacy string `router_session` key.
 * router_session stays (it backs the unique/composite indexes and accommodates
 * legacy session-name imports); router_id gives referential integrity + a clean
 * Eloquent relationship, replacing the scattered Router::find((int) $x->router_session).
 */
return new class extends Migration
{
    private array $tables = ['payment_customers', 'payment_transactions'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'router_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('router_id')->nullable()->after('tenant_id')->index();
            });

            // Backfill only where router_session maps to a real router id (new-app rows
            // store "(string) router.id"); legacy session-name rows stay null.
            $routerIds = DB::table('routers')->pluck('id')->map(fn ($id) => (string) $id)->all();
            if (! empty($routerIds)) {
                DB::table($table)
                    ->whereIn('router_session', $routerIds)
                    ->update(['router_id' => DB::raw('router_session')]);
            }
        }

        // DB-level FK is MySQL-only (SQLite can't ALTER-ADD foreign keys; the relationship
        // + tenant scope enforce integrity regardless).
        if (DB::getDriverName() === 'mysql') {
            foreach ($this->tables as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'router_id')) {
                    Schema::table($table, function (Blueprint $t) {
                        $t->foreign('router_id')->references('id')->on('routers')->nullOnDelete();
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'router_id')) {
                continue;
            }
            if (DB::getDriverName() === 'mysql') {
                Schema::table($table, fn (Blueprint $t) => $t->dropForeign(['router_id']));
            }
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('router_id'));
        }
    }
};
