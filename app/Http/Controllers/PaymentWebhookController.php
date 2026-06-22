<?php

namespace App\Http\Controllers;

use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\TenantInvoice;
use App\Services\BillingService;
use App\Services\Tenancy;
use App\Services\TenantBillingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Payment gateway webhook receivers — one method per gateway. Routes are public.
 *
 * Two payment kinds share each gateway's single callback URL, told apart by order_id:
 *   - "SUBINV-..."  → an ISP paying its SolitNet subscription (platform/Tenant #1 creds)
 *   - everything else → a tenant's own customer payment (that tenant's creds, resolved
 *                       from the PaymentTransaction)
 *
 * Every handler: verify signature → confirm "paid" → assert the gateway-reported amount
 * equals the stored/billed amount → activate/settle. Gateways are built via the shared
 * BillingService::makeGateway() factory so credential mapping lives in one place.
 */
class PaymentWebhookController extends Controller
{
    public function __construct(
        private BillingService $billing,
        private Tenancy $tenancy,
        private TenantBillingService $tenantBilling,
    ) {}

    /** Find a transaction by order_id ignoring tenant scope, then activate that tenant's context. */
    private function resolveTransaction(string $orderId): ?PaymentTransaction
    {
        $tx = $this->tenancy->runWithout(
            fn () => PaymentTransaction::where('order_id', $orderId)->first()
        );
        if ($tx) {
            $this->tenancy->set($tx->tenant_id);
        }

        return $tx;
    }

    /** Find a subscription invoice ignoring tenant scope (platform-level record). */
    private function resolveInvoice(int $invoiceId): ?TenantInvoice
    {
        return $this->tenancy->runWithout(fn () => TenantInvoice::find($invoiceId));
    }

    /** Gateway-reported paid amount, across the gateways' differing field names. */
    private function reportedAmount(array $payload): int
    {
        $raw = $payload['gross_amount']
            ?? $payload['amount']
            ?? $payload['paid_amount']
            ?? $payload['total_amount']
            ?? null;

        return (int) round((float) $raw);
    }

    /** True when the gateway-reported amount equals the amount we billed. */
    private function amountMatches(array $payload, float|string|int $expected): bool
    {
        return $this->reportedAmount($payload) === (int) round((float) $expected);
    }

    /** POST /webhook/midtrans — Midtrans payment notification. */
    public function midtrans(Request $request): Response
    {
        $payload = $request->json()->all();
        $orderId = $payload['order_id'] ?? '';
        if ($orderId === '') {
            return response('Bad request', 400);
        }

        $isPaid = in_array($payload['transaction_status'] ?? '', ['capture', 'settlement'], true)
            && ($payload['fraud_status'] ?? 'accept') !== 'deny';

        // Subscription payment (ISP → SolitNet) — verify with platform creds.
        if (($invId = TenantBillingService::invoiceIdFromOrder($orderId)) !== null) {
            $gw = $this->billing->makeGateway('midtrans', $this->tenantBilling->platformSettings());
            if (! $gw || ! $gw->verifyNotification($payload)) {
                Log::warning('webhook.midtrans.sig_invalid', ['order_id' => $orderId, 'kind' => 'subscription']);

                return response('Invalid signature', 403);
            }
            if ($isPaid && ($invoice = $this->resolveInvoice($invId))) {
                if (! $this->amountMatches($payload, $invoice->amount)) {
                    Log::warning('webhook.midtrans.amount_mismatch', ['order_id' => $orderId, 'expected' => $invoice->amount, 'reported' => $this->reportedAmount($payload)]);

                    return response('Amount mismatch', 422);
                }
                $this->tenantBilling->markPaid($invoice);
                Log::info('webhook.midtrans.subscription_paid', ['order_id' => $orderId, 'invoice' => $invId]);
            }

            return response('OK', 200);
        }

        // Customer payment (tenant's own).
        $tx = $this->resolveTransaction($orderId);
        if (! $tx) {
            return response('OK', 200);
        }
        $gw = $this->billing->makeGateway('midtrans', PaymentSetting::allSettings());
        if (! $gw || ! $gw->verifyNotification($payload)) {
            Log::warning('webhook.midtrans.sig_invalid', ['order_id' => $orderId, 'tenant' => $tx->tenant_id]);

            return response('Invalid signature', 403);
        }
        if ($isPaid) {
            if (! $this->amountMatches($payload, $tx->amount)) {
                Log::warning('webhook.midtrans.amount_mismatch', ['order_id' => $orderId, 'expected' => $tx->amount, 'reported' => $this->reportedAmount($payload)]);

                return response('Amount mismatch', 422);
            }
            $this->billing->activate($tx);
        }

        return response('OK', 200);
    }

    /** POST /webhook/xendit — Xendit invoice paid callback. */
    public function xendit(Request $request): Response
    {
        $payload = $request->json()->all();
        $headerToken = $request->header('x-callback-token', '');
        $orderId = $payload['external_id'] ?? '';
        if (empty($payload) || $orderId === '') {
            return response('Bad request', 400);
        }
        $isPaid = strtoupper($payload['status'] ?? '') === 'PAID';

        if (($invId = TenantBillingService::invoiceIdFromOrder($orderId)) !== null) {
            $gw = $this->billing->makeGateway('xendit', $this->tenantBilling->platformSettings());
            if (! $gw || ! $gw->verifyCallback($headerToken)) {
                Log::warning('webhook.xendit.token_invalid', ['order_id' => $orderId, 'kind' => 'subscription']);

                return response('Invalid callback token', 403);
            }
            if ($isPaid && ($invoice = $this->resolveInvoice($invId))) {
                if (! $this->amountMatches($payload, $invoice->amount)) {
                    Log::warning('webhook.xendit.amount_mismatch', ['order_id' => $orderId, 'expected' => $invoice->amount, 'reported' => $this->reportedAmount($payload)]);

                    return response('Amount mismatch', 422);
                }
                $this->tenantBilling->markPaid($invoice);
                Log::info('webhook.xendit.subscription_paid', ['order_id' => $orderId, 'invoice' => $invId]);
            }

            return response('OK', 200);
        }

        $tx = $this->resolveTransaction($orderId);
        if (! $tx) {
            return response('OK', 200);
        }
        $gw = $this->billing->makeGateway('xendit', PaymentSetting::allSettings());
        if (! $gw || ! $gw->verifyCallback($headerToken)) {
            Log::warning('webhook.xendit.token_invalid', ['order_id' => $orderId, 'tenant' => $tx->tenant_id]);

            return response('Invalid callback token', 403);
        }
        if ($isPaid) {
            if (! $this->amountMatches($payload, $tx->amount)) {
                Log::warning('webhook.xendit.amount_mismatch', ['order_id' => $orderId, 'expected' => $tx->amount, 'reported' => $this->reportedAmount($payload)]);

                return response('Amount mismatch', 422);
            }
            $this->billing->activate($tx);
        }

        return response('OK', 200);
    }

    /** POST /webhook/tripay — Tripay payment callback. */
    public function tripay(Request $request): Response
    {
        $rawBody = $request->getContent();
        $payload = json_decode($rawBody, true) ?? [];
        $signature = $request->header('x-callback-signature', '');
        $orderId = $payload['merchant_ref'] ?? '';
        if (empty($payload) || $orderId === '') {
            return response('Bad request', 400);
        }
        $isPaid = strtoupper($payload['status'] ?? '') === 'PAID';

        if (($invId = TenantBillingService::invoiceIdFromOrder($orderId)) !== null) {
            $gw = $this->billing->makeGateway('tripay', $this->tenantBilling->platformSettings());
            if (! $gw || ! $gw->verifyCallback($rawBody, $signature)) {
                Log::warning('webhook.tripay.sig_invalid', ['order_id' => $orderId, 'kind' => 'subscription']);

                return response('Invalid signature', 403);
            }
            if ($isPaid && ($invoice = $this->resolveInvoice($invId))) {
                if (! $this->amountMatches($payload, $invoice->amount)) {
                    Log::warning('webhook.tripay.amount_mismatch', ['order_id' => $orderId, 'expected' => $invoice->amount, 'reported' => $this->reportedAmount($payload)]);

                    return response('Amount mismatch', 422);
                }
                $this->tenantBilling->markPaid($invoice);
                Log::info('webhook.tripay.subscription_paid', ['order_id' => $orderId, 'invoice' => $invId]);
            }

            return response('OK', 200);
        }

        $tx = $this->resolveTransaction($orderId);
        if (! $tx) {
            return response('OK', 200);
        }
        $gw = $this->billing->makeGateway('tripay', PaymentSetting::allSettings());
        if (! $gw || ! $gw->verifyCallback($rawBody, $signature)) {
            Log::warning('webhook.tripay.sig_invalid', ['order_id' => $orderId, 'tenant' => $tx->tenant_id]);

            return response('Invalid signature', 403);
        }
        if ($isPaid) {
            if (! $this->amountMatches($payload, $tx->amount)) {
                Log::warning('webhook.tripay.amount_mismatch', ['order_id' => $orderId, 'expected' => $tx->amount, 'reported' => $this->reportedAmount($payload)]);

                return response('Amount mismatch', 422);
            }
            $this->billing->activate($tx);
        }

        return response('OK', 200);
    }
}
