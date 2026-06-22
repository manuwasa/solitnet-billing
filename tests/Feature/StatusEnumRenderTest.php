<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\PaymentCustomer;
use App\Models\PaymentTransaction;
use App\Models\Router;
use App\Services\FakeRouterOsService;
use App\Services\RouterOsService;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Blade coverage for the TransactionStatus enum cast: the portal history view must
 * render enum-status rows (match($tx->status->value) + Stringable) without error and
 * show the right labels — guards the enum refactor against a missed view site.
 */
class StatusEnumRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(RouterOsService::class, FakeRouterOsService::class);
    }

    public function test_portal_history_renders_enum_status_labels(): void
    {
        $tenant = $this->makeTenant();
        $tenancy = app(Tenancy::class);
        $tenancy->set($tenant->id);

        $router = Router::create([
            'session_name' => 'r1', 'host' => '10.0.0.1', 'port' => 8728, 'ssl' => false,
            'api_user' => 'admin', 'api_password' => 'pw', 'is_active' => true,
        ]);
        $customer = PaymentCustomer::create([
            'router_session' => (string) $router->id, 'router_id' => $router->id, 'ppp_username' => 'budi', 'phone' => '08123456789',
            'active_profile' => 'paket-10mbps', 'isolir_profile' => 'isolir', 'amount' => 100000,
        ]);

        $base = [
            'router_session' => (string) $router->id, 'router_id' => $router->id, 'ppp_username' => 'budi',
            'package_name' => 'paket-10mbps', 'amount' => 100000, 'gateway' => 'midtrans',
        ];
        PaymentTransaction::create($base + [
            'order_id' => 'SN-'.Str::upper(Str::random(8)), 'token' => Str::random(32),
            'status' => TransactionStatus::Paid, 'paid_at' => now(), 'created_at' => now(),
        ]);
        PaymentTransaction::create($base + [
            'order_id' => 'SN-'.Str::upper(Str::random(8)), 'token' => Str::random(32),
            'status' => TransactionStatus::Pending, 'created_at' => now(),
        ]);

        $tenancy->forget();

        $response = $this->withSession(['customer_portal' => [
            'customer_id' => $customer->id, 'tenant_id' => $tenant->id,
            'router_session' => (string) $router->id, 'router_id' => $router->id, 'username' => 'budi', 'phone' => '08123456789',
        ]])->get('/pelanggan/riwayat');

        $response->assertOk();
        $response->assertSee('Lunas');    // paid label
        $response->assertSee('Menunggu'); // pending label
    }
}
