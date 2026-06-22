<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\TenantStatus;
use App\Models\PaymentSetting;
use App\Models\TenantInvoice;

/**
 * Billing of ISPs (tenants) BY the platform (SolitNet).
 *
 * Uses SolitNet's own gateway account — stored as the internal Tenant #1's
 * payment_settings — to charge other tenants. Subscription order ids are prefixed
 * "SUBINV-" so the shared gateway webhook can tell them apart from a tenant's own
 * customer payments.
 */
class TenantBillingService
{
    public const PLATFORM_TENANT_ID = 1;

    public const ORDER_PREFIX = 'SUBINV-';

    public function __construct(private BillingService $billing, private Tenancy $tenancy) {}

    /** SolitNet's gateway credentials (Tenant #1's settings), read without tenant scope leakage. */
    public function platformSettings(): array
    {
        return $this->tenancy->runFor(self::PLATFORM_TENANT_ID, fn () => PaymentSetting::allSettings());
    }

    /** Build "SUBINV-{invoiceId}-{time}" and extract the invoice id from it. */
    public static function invoiceIdFromOrder(string $orderId): ?int
    {
        if (! str_starts_with($orderId, self::ORDER_PREFIX)) {
            return null;
        }
        $parts = explode('-', substr($orderId, strlen(self::ORDER_PREFIX)));

        return isset($parts[0]) && ctype_digit($parts[0]) ? (int) $parts[0] : null;
    }

    /** Create a gateway payment URL for an invoice; persists gateway/ref/url on it. */
    public function createPaymentUrl(TenantInvoice $invoice): ?string
    {
        $settings = $this->platformSettings();
        $gateway = $settings['default_gateway'] ?? 'midtrans';
        $gw = $this->billing->makeGateway($gateway, $settings);
        if (! $gw) {
            return null;
        }

        $orderId = self::ORDER_PREFIX.$invoice->id.'-'.time();
        $tenant = $invoice->tenant;

        $result = $gw->createTransaction(
            $orderId,
            (float) $invoice->amount,
            $tenant->name,
            $tenant->owner_phone ?? '',
            'Langganan SolitNet — '.($invoice->plan->name ?? 'Paket')
        );

        if (! ($result['success'] ?? false)) {
            return null;
        }

        $invoice->update([
            'method' => 'gateway',
            'gateway' => $gateway,
            'gateway_ref' => $orderId,
            'payment_url' => $result['payment_url'],
        ]);

        return $result['payment_url'];
    }

    /** Mark an invoice paid and extend the tenant's subscription. Shared by manual & webhook paths. */
    public function markPaid(TenantInvoice $invoice): void
    {
        if ($invoice->status === InvoiceStatus::Paid) {
            return;
        }
        $invoice->update(['status' => InvoiceStatus::Paid, 'paid_at' => now()]);
        $invoice->tenant->update([
            'status' => TenantStatus::Active,
            'active_until' => $invoice->period_end,
        ]);
    }
}
