<?php

namespace Tests;

use App\Models\PaymentSetting;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // The settings cache is a per-request static; clear it so it can't bleed between tests.
        PaymentSetting::flushCache();
    }

    protected function makePlan(array $attrs = []): Plan
    {
        return Plan::create(array_merge([
            'name' => 'Test Plan',
            'slug' => 'plan-'.Str::random(8),
            'price' => 0,
            'billing_period' => 'monthly',
            'max_routers' => null,
            'max_customers' => null,
            'features' => ['whatsapp', 'payment_gateway', 'tickets', 'inventory', 'api'],
            'is_active' => true,
            'sort_order' => 0,
        ], $attrs));
    }

    protected function makeTenant(array $attrs = []): Tenant
    {
        if (! isset($attrs['plan_id'])) {
            $attrs['plan_id'] = $this->makePlan()->id;
        }

        return Tenant::create(array_merge([
            'name' => 'Tenant '.Str::random(4),
            'slug' => 'tenant-'.Str::random(8),
            'status' => 'active',
            'active_until' => now()->addYear(),
        ], $attrs));
    }

    /** Set the active tenant context (mirrors what the SetTenant middleware does for HTTP). */
    protected function actingTenant(Tenant $tenant): void
    {
        app(Tenancy::class)->set($tenant->id);
    }
}
