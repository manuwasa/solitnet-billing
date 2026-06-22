<?php

namespace App\Providers;

use App\Models\Router;
use App\Services\FakeRouterOsService;
use App\Services\RouterContext;
use App\Services\RouterOsService;
use App\Support\Feature;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Active-tenant holder for multi-tenant isolation (read by TenantScope).
        $this->app->singleton(\App\Services\Tenancy::class);

        // Demo/UI testing without a real MikroTik: MIKROTIK_FAKE=true
        if (config('services.mikrotik.fake')) {
            $this->app->bind(RouterOsService::class, FakeRouterOsService::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Share the router switcher data with the admin layout.
        View::composer('layouts.admin', function ($view) {
            $view->with([
                'navRouters'   => Router::orderBy('session_name')->get(),
                'activeRouter' => RouterContext::current(),
            ]);
        });

        // @feature('tickets') ... @endfeature — show only if the tenant's plan grants it.
        Blade::if('feature', fn (string $feature) => Feature::has($feature));
    }
}
