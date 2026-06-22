<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        // Daily expiry check — run at 07:00 server time (adjust as needed).
        // On cPanel: cron every minute → php artisan schedule:run
        $schedule->command('billing:check-expiry')->dailyAt('07:00');

        // Suspend tenants whose subscription/trial lapsed.
        $schedule->command('tenants:check-subscription')->dailyAt('01:00');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'customer.portal' => \App\Http\Middleware\CustomerPortalMiddleware::class,
            'tenant'          => \App\Http\Middleware\SetTenant::class,
            'tenant.active'   => \App\Http\Middleware\EnsureTenantActive::class,
            'feature'         => \App\Http\Middleware\CheckFeature::class,
            'role'            => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'      => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
