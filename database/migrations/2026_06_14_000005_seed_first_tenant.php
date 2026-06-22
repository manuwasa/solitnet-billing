<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 data migration: turn the existing single-ISP install into "Tenant #1".
 *  - create an internal plan + Tenant #1 (SolitNet)
 *  - backfill tenant_id = 1 on every existing row
 *  - create a platform super_admin account (tenant_id = null)
 * Idempotent and wrapped in a transaction.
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
        DB::transaction(function () {
            $now = now();

            // 1. Internal plan (unlimited, all features) for SolitNet itself.
            $planId = DB::table('plans')->where('slug', 'internal')->value('id');
            if (! $planId) {
                $planId = DB::table('plans')->insertGetId([
                    'name'          => 'Internal',
                    'slug'          => 'internal',
                    'price'         => 0,
                    'billing_period'=> 'monthly',
                    'max_routers'   => null,
                    'max_customers' => null,
                    'features'      => json_encode(['whatsapp', 'payment_gateway', 'tickets', 'inventory', 'api']),
                    'is_active'     => true,
                    'sort_order'    => 0,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }

            // 2. Tenant #1 = SolitNet (the current ISP).
            $tenantId = DB::table('tenants')->where('slug', 'solitnet')->value('id');
            if (! $tenantId) {
                $tenantId = DB::table('tenants')->insertGetId([
                    'name'         => 'SolitNet',
                    'slug'         => 'solitnet',
                    'plan_id'      => $planId,
                    'status'       => 'active',
                    'active_until' => '2099-12-31 00:00:00',
                    'owner_name'   => 'Administrator',
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }

            // 3. Backfill existing rows to Tenant #1 (users included — super_admin made AFTER this).
            foreach ($this->tables as $table) {
                if (Schema::hasColumn($table, 'tenant_id')) {
                    DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
                }
            }

            // 4. Platform super_admin role + account (tenant_id = null).
            $roleExists = DB::table('roles')->where('name', 'super_admin')->where('guard_name', 'web')->exists();
            if (! $roleExists) {
                DB::table('roles')->insert([
                    'name' => 'super_admin', 'guard_name' => 'web',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $roleId = DB::table('roles')->where('name', 'super_admin')->where('guard_name', 'web')->value('id');

            $superId = DB::table('users')->where('email', 'superadmin@solitnet.local')->value('id');
            if (! $superId) {
                $superId = DB::table('users')->insertGetId([
                    'name'       => 'Super Admin',
                    'email'      => 'superadmin@solitnet.local',
                    'password'   => Hash::make('password'),
                    'tenant_id'  => null,   // platform-level, no tenant
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            // Assign super_admin role via spatie pivot (model_has_roles), if not already.
            $hasRole = DB::table('model_has_roles')
                ->where('role_id', $roleId)
                ->where('model_type', \App\Models\User::class)
                ->where('model_id', $superId)
                ->exists();
            if (! $hasRole) {
                DB::table('model_has_roles')->insert([
                    'role_id'    => $roleId,
                    'model_type' => \App\Models\User::class,
                    'model_id'   => $superId,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Remove the super_admin account; leave backfilled tenant_id values (harmless).
        $superId = DB::table('users')->where('email', 'superadmin@solitnet.local')->value('id');
        if ($superId) {
            DB::table('model_has_roles')->where('model_id', $superId)
                ->where('model_type', \App\Models\User::class)->delete();
            DB::table('users')->where('id', $superId)->delete();
        }
        DB::table('tenants')->where('slug', 'solitnet')->delete();
        DB::table('plans')->where('slug', 'internal')->delete();
    }
};
