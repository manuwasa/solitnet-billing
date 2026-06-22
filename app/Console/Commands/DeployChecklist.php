<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeployChecklist extends Command
{
    protected $signature   = 'solitnet:deploy-check';
    protected $description = 'Check that the production environment is configured correctly';

    public function handle(): int
    {
        $this->info('SolitNet Billing — Deployment Checklist');
        $this->line(str_repeat('─', 60));

        $ok = true;

        // 1. APP_KEY set
        $ok &= $this->check('APP_KEY is set', fn() => strlen(config('app.key')) >= 32);

        // 2. APP_DEBUG off
        $ok &= $this->check('APP_DEBUG is false (production safety)', fn() => ! config('app.debug'));

        // 3. DB connects
        $ok &= $this->check('Database connection works', function () {
            DB::connection()->getPdo();
            return true;
        });

        // 4. Key tables exist
        foreach (['users', 'routers', 'payment_customers', 'payment_transactions', 'payment_settings', 'jobs', 'sessions', 'cache'] as $table) {
            $ok &= $this->check("Table '{$table}' exists", fn() => Schema::hasTable($table));
        }

        // 5. Storage writable
        $ok &= $this->check('storage/ is writable', fn() => is_writable(storage_path()));
        $ok &= $this->check('public/storage symlink or dir exists', fn() => file_exists(public_path('storage')));

        // 6. Session + queue + cache drivers are NOT redis/memcached
        $ok &= $this->check('SESSION_DRIVER is database (cPanel-safe)', fn() => config('session.driver') === 'database');
        $ok &= $this->check('QUEUE_CONNECTION is database (cPanel-safe)', fn() => config('queue.default') === 'database');
        $ok &= $this->check('CACHE_STORE is database (cPanel-safe)', fn() => config('cache.default') === 'database');

        // 7. Roles seeded
        $ok &= $this->check('Roles seeded (admin/operator/partner/customer)', function () {
            return DB::table('roles')->whereIn('name', ['admin', 'operator', 'partner', 'customer'])->count() === 4;
        });

        // 8. Payment settings seeded
        $ok &= $this->check('Payment settings seeded', function () {
            return DB::table('payment_settings')->count() >= 10;
        });

        // 9. At least one router imported
        $ok &= $this->check('At least one router record exists', fn() => DB::table('routers')->count() > 0);

        // 10. At least one admin user
        $ok &= $this->check('At least one admin user exists', function () {
            $admin = DB::table('users')->first();
            if (! $admin) return false;
            return DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', 'admin')
                ->where('model_has_roles.model_type', \App\Models\User::class)
                ->exists();
        });

        $this->line('');
        if ($ok) {
            $this->info('All checks passed. Ready for production.');
            $this->newLine();
            $this->line('<fg=yellow>cPanel cron job to add (every minute):</>');
            $this->line('  * * * * * /usr/local/bin/php ' . base_path('artisan') . ' schedule:run >> /dev/null 2>&1');
            $this->newLine();
            $this->line('<fg=yellow>cPanel cron job for queue worker (every minute):</>');
            $this->line('  * * * * * /usr/local/bin/php ' . base_path('artisan') . ' queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1');
        } else {
            $this->error('Some checks failed. Fix the issues above before going live.');
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function check(string $label, callable $test): bool
    {
        try {
            $result = $test();
        } catch (\Throwable $e) {
            $result = false;
        }

        if ($result) {
            $this->line(" <fg=green>✔</> {$label}");
        } else {
            $this->line(" <fg=red>✘</> {$label}");
        }

        return (bool) $result;
    }
}
