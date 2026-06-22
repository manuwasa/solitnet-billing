<?php

namespace Tests\Feature;

use App\Models\PaymentCustomer;
use App\Models\Router;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The core multi-tenant guarantee: a tenant only ever sees its own rows, and
 * tenant_id is stamped automatically (and cannot be spoofed via mass assignment).
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_id_is_autofilled_and_queries_are_scoped(): void
    {
        $a = $this->makeTenant();
        $b = $this->makeTenant();
        $tenancy = app(Tenancy::class);

        // Create data as tenant A.
        $tenancy->set($a->id);
        $router = Router::create([
            'session_name' => 'routerA', 'host' => '10.0.0.1', 'port' => 8728, 'ssl' => false,
            'api_user' => 'admin', 'api_password' => 'secret', 'is_active' => true,
        ]);
        PaymentCustomer::create([
            'router_session' => (string) $router->id, 'router_id' => $router->id, 'ppp_username' => 'budi', 'phone' => '08123456789',
            'active_profile' => 'paket-10mbps', 'isolir_profile' => 'isolir', 'amount' => 100000,
        ]);

        $this->assertSame($a->id, $router->tenant_id, 'tenant_id is auto-filled from the active tenant');
        $this->assertSame(1, Router::count());
        $this->assertSame(1, PaymentCustomer::count());
        $this->assertSame($router->id, PaymentCustomer::first()->router->id, 'ARC-26: router() FK relationship resolves');

        // As tenant B: must see nothing of A's.
        $tenancy->set($b->id);
        $this->assertSame(0, Router::count(), 'tenant B must not see tenant A routers');
        $this->assertSame(0, PaymentCustomer::count(), 'tenant B must not see tenant A customers');
        $this->assertNull(Router::find($router->id), 'cross-tenant find is blocked by the global scope');

        // Back to A: data is visible again.
        $tenancy->set($a->id);
        $this->assertSame(1, Router::count());
        $this->assertNotNull(Router::find($router->id));
    }

    public function test_tenant_id_cannot_be_mass_assigned(): void
    {
        $a = $this->makeTenant();
        $b = $this->makeTenant();

        app(Tenancy::class)->set($a->id);
        // Attempt to spoof tenant_id via create payload — it must be ignored ($fillable omits it).
        $router = Router::create([
            'session_name' => 'routerA', 'host' => '10.0.0.1', 'port' => 8728, 'ssl' => false,
            'api_user' => 'admin', 'api_password' => 'secret', 'is_active' => true,
            'tenant_id' => $b->id,
        ]);

        $this->assertSame($a->id, $router->tenant_id, 'tenant_id cannot be overridden via mass assignment');
    }
}
