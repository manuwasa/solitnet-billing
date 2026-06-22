<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\PartnerCustomer;
use App\Models\PaymentCustomer;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\Router;
use App\Models\Tenant;
use App\Services\FakeRouterOsService;
use App\Services\RouterOsService;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The money path. Proves the gateway webhooks only activate service on a valid
 * signature AND a matching amount, and that a replayed callback can't double-process.
 * Covers SEC-02 (Xendit forgery), SEC-07 (amount tampering), BIL-08 (idempotency).
 */
class WebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // No real MikroTik in tests — the fake returns canned data for "budi".
        $this->app->bind(RouterOsService::class, FakeRouterOsService::class);
    }

    /** @return array{0:Tenant,1:Router,2:PaymentTransaction} */
    private function seedTx(string $gateway, float $amount, array $settings = []): array
    {
        $tenant = $this->makeTenant();
        $tenancy = app(Tenancy::class);
        $tenancy->set($tenant->id);

        $router = Router::create([
            'session_name' => 'r1', 'host' => '10.0.0.1', 'port' => 8728, 'ssl' => false,
            'api_user' => 'admin', 'api_password' => 'pw', 'is_active' => true,
        ]);
        PaymentCustomer::create([
            'router_session' => (string) $router->id, 'router_id' => $router->id, 'ppp_username' => 'budi', 'phone' => '08123456789',
            'active_profile' => 'paket-10mbps', 'isolir_profile' => 'isolir', 'amount' => $amount,
        ]);
        foreach ($settings as $k => $v) {
            PaymentSetting::put($k, $v);
        }
        $tx = PaymentTransaction::create([
            'order_id' => 'SN-'.Str::upper(Str::random(8)), 'router_session' => (string) $router->id, 'router_id' => $router->id,
            'ppp_username' => 'budi', 'package_name' => 'paket-10mbps', 'amount' => $amount,
            'gateway' => $gateway, 'token' => Str::random(32), 'status' => 'pending', 'created_at' => now(),
        ]);

        $tenancy->forget(); // a real webhook arrives with no tenant context

        return [$tenant, $router, $tx];
    }

    private function midtransPayload(string $orderId, $gross, string $serverKey): array
    {
        $statusCode = '200';

        return [
            'order_id' => $orderId, 'status_code' => $statusCode, 'gross_amount' => (string) $gross,
            'transaction_status' => 'settlement', 'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $orderId.$statusCode.(string) $gross.$serverKey),
        ];
    }

    public function test_valid_midtrans_callback_activates_service(): void
    {
        [$tenant, , $tx] = $this->seedTx('midtrans', 150000, ['midtrans_server_key' => 'serverkey123']);

        $this->postJson('/webhook/midtrans', $this->midtransPayload($tx->order_id, 150000, 'serverkey123'))
            ->assertOk();

        app(Tenancy::class)->set($tenant->id);
        $this->assertSame(TransactionStatus::Paid, $tx->fresh()->status);
    }

    public function test_invalid_signature_does_not_activate(): void
    {
        [$tenant, , $tx] = $this->seedTx('midtrans', 150000, ['midtrans_server_key' => 'serverkey123']);

        $payload = $this->midtransPayload($tx->order_id, 150000, 'serverkey123');
        $payload['signature_key'] = 'forged';

        $this->postJson('/webhook/midtrans', $payload)->assertStatus(403);

        app(Tenancy::class)->set($tenant->id);
        $this->assertSame(TransactionStatus::Pending, $tx->fresh()->status, 'a forged signature must not mark the tx paid');
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        [$tenant, , $tx] = $this->seedTx('midtrans', 150000, ['midtrans_server_key' => 'serverkey123']);

        // Validly-signed, but for a LOWER amount than billed.
        $this->postJson('/webhook/midtrans', $this->midtransPayload($tx->order_id, 1000, 'serverkey123'))
            ->assertStatus(422);

        app(Tenancy::class)->set($tenant->id);
        $this->assertSame(TransactionStatus::Pending, $tx->fresh()->status, 'SEC-07: under-payment must not activate');
    }

    public function test_xendit_forged_token_is_rejected(): void
    {
        [$tenant, , $tx] = $this->seedTx('xendit', 150000, ['xendit_callback_token' => 'real-token']);

        $body = ['external_id' => $tx->order_id, 'status' => 'PAID', 'amount' => 150000];
        $this->postJson('/webhook/xendit', $body, ['x-callback-token' => 'WRONG-token'])
            ->assertStatus(403);

        app(Tenancy::class)->set($tenant->id);
        $this->assertSame(TransactionStatus::Pending, $tx->fresh()->status, 'SEC-02: a forged Xendit token must not activate');
    }

    public function test_replayed_callback_does_not_double_process(): void
    {
        [$tenant, $router, $tx] = $this->seedTx('midtrans', 150000, ['midtrans_server_key' => 'serverkey123']);

        // Assign budi to a partner so each activation would credit commission.
        app(Tenancy::class)->set($tenant->id);
        $partner = Partner::create([
            'name' => 'Reseller', 'email' => 'r@example.com', 'commission_pct' => 10, 'balance' => 0, 'is_active' => true,
        ]);
        PartnerCustomer::create([
            'partner_id' => $partner->id, 'router_session' => (string) $router->id, 'router_id' => $router->id, 'ppp_username' => 'budi',
        ]);
        app(Tenancy::class)->forget();

        $payload = $this->midtransPayload($tx->order_id, 150000, 'serverkey123');
        $this->postJson('/webhook/midtrans', $payload)->assertOk();
        $this->postJson('/webhook/midtrans', $payload)->assertOk(); // replay

        app(Tenancy::class)->set($tenant->id);
        $this->assertSame(TransactionStatus::Paid, $tx->fresh()->status);
        $this->assertSame(1, PartnerCommission::count(), 'BIL-08: a replayed callback must credit commission only once');
        $this->assertEqualsWithDelta(15000, (float) $partner->fresh()->balance, 0.01, 'partner balance credited exactly once');
    }
}
