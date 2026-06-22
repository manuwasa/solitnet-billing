<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\TenantStatus;
use App\Models\TenantInvoice;
use App\Models\User;
use App\Services\TenantBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * InvoiceStatus enum cast: the tenant billing view renders status labels (Blade coverage),
 * and markPaid flips the invoice to paid + reactivates the tenant.
 */
class InvoiceStatusTest extends TestCase
{
    use RefreshDatabase;

    private function invoice(int $tenantId, int $planId, InvoiceStatus $status): TenantInvoice
    {
        return TenantInvoice::create([
            'tenant_id' => $tenantId, 'plan_id' => $planId, 'amount' => 50000,
            'period_start' => now(), 'period_end' => now()->addMonth(),
            'status' => $status, 'method' => 'manual',
            'paid_at' => $status === InvoiceStatus::Paid ? now() : null,
        ]);
    }

    public function test_tenant_billing_page_renders_invoice_status_labels(): void
    {
        $tenant = $this->makeTenant();
        $user = User::create([
            'name' => 'Owner', 'email' => Str::random(8).'@example.com', 'password' => 'secret',
        ]);
        $user->tenant_id = $tenant->id;
        $user->save();

        $this->invoice($tenant->id, $tenant->plan_id, InvoiceStatus::Paid);
        $this->invoice($tenant->id, $tenant->plan_id, InvoiceStatus::Pending);

        $this->actingAs($user)
            ->get('/langganan/tagihan')
            ->assertOk()
            ->assertSee('Lunas')        // paid invoice
            ->assertSee('Belum bayar'); // pending invoice
    }

    public function test_mark_paid_settles_invoice_and_reactivates_tenant(): void
    {
        $tenant = $this->makeTenant(['status' => 'suspended', 'active_until' => now()->subDay()]);
        $invoice = $this->invoice($tenant->id, $tenant->plan_id, InvoiceStatus::Pending);

        app(TenantBillingService::class)->markPaid($invoice);

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(TenantStatus::Active, $tenant->fresh()->status, 'paying an invoice reactivates the tenant');
    }
}
