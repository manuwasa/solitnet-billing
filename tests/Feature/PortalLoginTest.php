<?php

namespace Tests\Feature;

use App\Models\PaymentCustomer;
use App\Models\Router;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Customer portal login: matches a phone in any stored format (08xxx / 628xxx) — QUA-22 —
 * while staying scoped to the ISP identified by ?t=<slug> so it can't cross tenants.
 */
class PortalLoginTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(int $tenantId, string $phone): void
    {
        $tenancy = app(Tenancy::class);
        $tenancy->set($tenantId);
        $router = Router::create([
            'session_name' => 'r1', 'host' => '10.0.0.1', 'port' => 8728, 'ssl' => false,
            'api_user' => 'admin', 'api_password' => 'pw', 'is_active' => true,
        ]);
        PaymentCustomer::create([
            'router_session' => (string) $router->id, 'router_id' => $router->id, 'ppp_username' => 'budi', 'phone' => $phone,
            'active_profile' => 'paket-10mbps', 'isolir_profile' => 'isolir', 'amount' => 100000,
        ]);
        $tenancy->forget();
    }

    public function test_login_matches_phone_stored_as_local_when_typed_as_e164(): void
    {
        $tenant = $this->makeTenant();
        $this->makeCustomer($tenant->id, '08123456789'); // stored local

        $this->post('/pelanggan/login', ['t' => $tenant->slug, 'query' => '628123456789'])
            ->assertRedirect(route('portal.dashboard'));

        $this->assertNotNull(session('customer_portal'));
    }

    public function test_login_is_scoped_to_the_tenant_slug(): void
    {
        $a = $this->makeTenant();
        $b = $this->makeTenant();
        $this->makeCustomer($b->id, '08123456789'); // customer belongs to tenant B

        // Trying to log in against tenant A's slug must not match tenant B's customer.
        $this->post('/pelanggan/login', ['t' => $a->slug, 'query' => '628123456789'])
            ->assertSessionHasErrors('query');

        $this->assertNull(session('customer_portal'));
    }
}
