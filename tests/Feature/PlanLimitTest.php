<?php

namespace Tests\Feature;

use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy;
use App\Support\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Plan-limit and feature-flag enforcement (Feature helper). Internal/unlimited
 * plans never block; capped plans block at the limit; feature flags follow the plan.
 */
class PlanLimitTest extends TestCase
{
    use RefreshDatabase;

    private function actAsTenantUser(Tenant $tenant): void
    {
        $user = User::create([
            'name' => 'Admin', 'email' => Str::random(8).'@example.com', 'password' => 'secret',
        ]);
        $user->tenant_id = $tenant->id;
        $user->save();

        $this->actingAs($user);
        app(Tenancy::class)->set($tenant->id);
    }

    private function makeRouter(string $name): Router
    {
        return Router::create([
            'session_name' => $name, 'host' => '10.0.0.1', 'port' => 8728, 'ssl' => false,
            'api_user' => 'admin', 'api_password' => 'pw', 'is_active' => true,
        ]);
    }

    public function test_router_limit_blocks_when_reached(): void
    {
        $plan = $this->makePlan(['max_routers' => 1, 'features' => ['payment_gateway']]);
        $this->actAsTenantUser($this->makeTenant(['plan_id' => $plan->id]));

        $this->assertTrue(Feature::canAddRouter(), 'can add the first router (0 < 1)');
        $this->makeRouter('r1');
        $this->assertFalse(Feature::canAddRouter(), 'blocked at the limit (1 >= 1)');
    }

    public function test_unlimited_plan_never_blocks(): void
    {
        $plan = $this->makePlan(['max_routers' => null]);
        $this->actAsTenantUser($this->makeTenant(['plan_id' => $plan->id]));

        $this->makeRouter('r1');
        $this->makeRouter('r2');
        $this->makeRouter('r3');

        $this->assertTrue(Feature::canAddRouter(), 'a null limit is unlimited');
    }

    public function test_feature_flags_follow_the_plan(): void
    {
        $plan = $this->makePlan(['features' => ['payment_gateway']]);
        $this->actAsTenantUser($this->makeTenant(['plan_id' => $plan->id]));

        $this->assertTrue(Feature::has('payment_gateway'));
        $this->assertFalse(Feature::has('tickets'), 'a feature not granted by the plan is denied');
    }
}
