<?php

namespace App\Http\Controllers\Platform;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Router;
use App\Models\Tenant;

class DashboardController extends Controller
{
    public function index()
    {
        // Platform routes carry no tenant scope, so these counts span all tenants.
        $stats = [
            'tenants' => Tenant::count(),
            'active' => Tenant::where('status', TenantStatus::Active)->count(),
            'trial' => Tenant::where('status', TenantStatus::Trial)->count(),
            'suspended' => Tenant::where('status', TenantStatus::Suspended)->count(),
            'plans' => Plan::count(),
            'routers' => Router::count(),
        ];

        $tenants = Tenant::with('plan')->latest()->take(10)->get();

        return view('platform.dashboard', compact('stats', 'tenants'));
    }

    /** POST /platform/run-expiry — manually run the expiry check for ALL tenants. */
    public function runExpiry()
    {
        \Artisan::call('billing:check-expiry');

        return back()->with('ok', 'Expiry check dijalankan untuk semua tenant: '.trim(\Artisan::output()));
    }
}
