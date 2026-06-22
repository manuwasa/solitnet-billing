<?php

namespace App\Console\Commands;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Suspends tenants whose subscription has lapsed. Run daily via the scheduler.
 *  - active tenant past active_until  → suspended
 *  - trial tenant past trial_ends_at  → suspended
 * The internal tenant (active_until far in the future) is never affected.
 */
class CheckTenantSubscription extends Command
{
    protected $signature = 'tenants:check-subscription {--dry-run : Show what would change without saving}';

    protected $description = 'Suspend tenants whose subscription/trial has expired';

    public function handle(): int
    {
        $dry = $this->option('dry-run');
        $now = now();
        $suspended = 0;

        $candidates = Tenant::whereIn('status', [TenantStatus::Active, TenantStatus::Trial])->get();

        foreach ($candidates as $tenant) {
            $expired = ($tenant->active_until && $tenant->active_until->lt($now))
                || ($tenant->status === TenantStatus::Trial && $tenant->trial_ends_at && $tenant->trial_ends_at->lt($now));

            if (! $expired) {
                continue;
            }

            $this->line("[SUSPEND] {$tenant->name} (until: ".($tenant->active_until?->format('Y-m-d') ?? 'trial').')');
            if (! $dry) {
                $tenant->update(['status' => TenantStatus::Suspended]);
            }
            $suspended++;
        }

        $this->info("Done — suspended: {$suspended}".($dry ? ' (dry-run)' : ''));

        return self::SUCCESS;
    }
}
