<?php

namespace App\Services;

use App\Enums\CommissionStatus;
use App\Enums\TransactionStatus;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\PartnerCustomer;
use App\Models\PaymentCustomer;
use App\Models\PaymentNotificationLog;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Core billing logic: activate/isolir PPPoE users, create transactions,
 * send WhatsApp notifications. Shared by CheckExpiryCommand and webhook callbacks.
 * Ported verbatim from payment/callback/_activate.php and api/check_expiry.php.
 */
class BillingService
{
    private RouterOsService $ros;

    public function __construct(RouterOsService $ros)
    {
        $this->ros = $ros;
    }

    // ─── Activation (called after confirmed payment) ───────────────────────

    /**
     * Activate PPPoE user: profile isolir→active, kick session, reset scheduler,
     * mark transaction paid, send WA success notification.
     * Verbatim port of _activate.php::activatePppUser().
     */
    public function activate(PaymentTransaction $tx): bool
    {
        if ($tx->status !== TransactionStatus::Pending) {
            return false;
        }

        $router = $tx->router;
        if (! $router) {
            Log::warning('billing.activate.router_missing', ['order_id' => $tx->order_id, 'router_session' => $tx->router_session]);

            return false;
        }

        $customer = PaymentCustomer::where('router_session', $tx->router_session)
            ->where('ppp_username', $tx->ppp_username)
            ->first();

        $activeProfile = $customer?->active_profile ?? '';
        if (empty($activeProfile)) {
            Log::warning('billing.activate.no_active_profile', ['order_id' => $tx->order_id, 'user' => $tx->ppp_username]);

            return false;
        }

        // ── RouterOS side: switch isolir→active, kick session, reset scheduler.
        // Wrapped so a dropped socket can't leak the connection or crash the webhook.
        try {
            if (! $this->ros->connectRouter($router)) {
                Log::warning('billing.activate.router_unreachable', ['order_id' => $tx->order_id, 'router' => $router->id]);

                return false;
            }

            // Find PPP secret .id
            $secrets = $this->ros->comm('/ppp/secret/print', ['?name' => $tx->ppp_username]);
            $secretId = $secrets[0]['.id'] ?? null;
            if (! $secretId) {
                Log::warning('billing.activate.secret_missing', ['order_id' => $tx->order_id, 'user' => $tx->ppp_username]);

                return false;
            }

            // Switch profile from isolir → active packet
            $this->ros->comm('/ppp/secret/set', ['.id' => $secretId, 'profile' => $activeProfile]);

            // Kick active session so reconnect gets new IP pool
            $sessions = $this->ros->comm('/ppp/active/print', ['?name' => $tx->ppp_username]);
            foreach ($sessions as $sess) {
                if (! empty($sess['.id'])) {
                    $this->ros->comm('/ppp/active/remove', ['.id' => $sess['.id']]);
                }
            }

            // Re-enable scheduler and reset start-date to today
            $sch = $this->ros->comm('/system/scheduler/print', ['?name' => $tx->ppp_username]);
            if (! empty($sch[0]['.id'])) {
                $this->ros->comm('/system/scheduler/set', [
                    '.id' => $sch[0]['.id'],
                    'start-date' => strtolower(date('M/d/Y')),
                    'disabled' => 'no',
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('billing.activate.router_error', ['order_id' => $tx->order_id, 'error' => $e->getMessage()]);

            return false;
        } finally {
            $this->ros->disconnect();
        }

        // ── Settlement: atomically claim the pending→paid transition so a concurrent
        // gateway retry can't double-process (and double-credit partner commission).
        // Only the caller that actually flips pending→paid runs the commission.
        $claimed = DB::transaction(function () use ($tx) {
            $affected = PaymentTransaction::where('id', $tx->id)
                ->where('status', TransactionStatus::Pending)
                ->update(['status' => TransactionStatus::Paid, 'paid_at' => now()]);
            if (! $affected) {
                return false;
            }
            $tx->refresh();
            $this->creditPartnerCommission($tx);

            return true;
        });

        if (! $claimed) {
            Log::info('billing.activate.already_settled', ['order_id' => $tx->order_id]);

            return false;
        }

        // WA success notification (best-effort, outside the settlement transaction)
        $settings = PaymentSetting::allSettings();
        if (! empty($settings['wablas_token']) && ! empty($customer?->phone)) {
            $wa = new WablasApi($settings['wablas_domain'] ?? 'solo.wablas.com', $settings['wablas_token']);
            $msg = $this->buildSuccessMessage($settings['wa_success_template'] ?? '', $tx, $customer, $settings);
            $wa->send($customer->phone, $msg);
        }

        $this->logNotification(
            $tx->router_session, $tx->ppp_username,
            $customer?->phone ?? '', 'payment_success', null, $tx->id
        );

        Log::info('billing.activate.success', ['order_id' => $tx->order_id, 'tenant' => $tx->tenant_id, 'user' => $tx->ppp_username]);

        return true;
    }

    /** Credit partner commission for a paid transaction. Called inside the settlement transaction. */
    private function creditPartnerCommission(PaymentTransaction $tx): void
    {
        $pc = PartnerCustomer::where('router_session', $tx->router_session)
            ->where('ppp_username', $tx->ppp_username)
            ->first();
        if (! $pc) {
            return;
        }
        $partner = Partner::find($pc->partner_id);
        if ($partner && $partner->is_active && $partner->commission_pct > 0) {
            $commission = round((float) $tx->amount * (float) $partner->commission_pct / 100, 2);
            PartnerCommission::create([
                'partner_id' => $partner->id,
                'payment_transaction_id' => $tx->id,
                'amount' => $commission,
                'type' => 'sale',
                'note' => "Auto: {$tx->ppp_username} - {$tx->order_id}",
                'status' => CommissionStatus::Pending,
            ]);
            $partner->increment('balance', $commission);
        }
    }

    // ─── Isolir ────────────────────────────────────────────────────────────

    /**
     * Set PPP secret profile → isolir and kick active session.
     * Verbatim port of the expired-user block in check_expiry.php.
     */
    public function isolirUser(RouterOsService $ros, string $username, string $isolirProfile): bool
    {
        $sec = $ros->comm('/ppp/secret/print', ['?name' => $username]);
        if (empty($sec[0]['.id'])) {
            return false;
        }

        $currentProfile = $sec[0]['profile'] ?? '';
        if ($currentProfile === $isolirProfile) {
            return true; // already isolated
        }

        $ros->comm('/ppp/secret/set', ['.id' => $sec[0]['.id'], 'profile' => $isolirProfile]);

        $sessions = $ros->comm('/ppp/active/print', ['?name' => $username]);
        foreach ($sessions as $sess) {
            if (! empty($sess['.id'])) {
                $ros->comm('/ppp/active/remove', ['.id' => $sess['.id']]);
            }
        }

        return true;
    }

    // ─── Transaction helpers ────────────────────────────────────────────────

    public function getOrCreateTransaction(
        string $routerSession,
        string $username,
        string $packageName,
        float $amount,
        string $gateway
    ): PaymentTransaction {
        $existing = PaymentTransaction::where('router_session', $routerSession)
            ->where('ppp_username', $username)
            ->where('status', TransactionStatus::Pending)
            ->first();

        if ($existing) {
            return $existing;
        }

        return PaymentTransaction::create([
            'order_id' => 'SN-'.strtoupper(Str::random(8)).'-'.time(),
            'router_session' => $routerSession,
            'router_id' => (int) $routerSession,
            'ppp_username' => $username,
            'package_name' => $packageName,
            'amount' => $amount,
            'gateway' => $gateway,
            'payment_url' => null,
            'token' => Str::random(32),
            'status' => TransactionStatus::Pending,
            'expired_at' => now()->addDays(3),
            'created_at' => now(),
        ]);
    }

    public function createGatewayUrl(PaymentTransaction $tx, ?PaymentCustomer $customer, array $settings): ?string
    {
        $gw = $this->makeGateway($tx->gateway, $settings);
        if (! $gw) {
            return null;
        }
        $result = $gw->createTransaction(
            $tx->order_id,
            (float) $tx->amount,
            $tx->ppp_username,
            $customer?->phone ?? '',
            'Paket Internet '.$tx->package_name
        );

        return $result['success'] ? $result['payment_url'] : null;
    }

    public function makeGateway(string $gateway, array $settings): ?object
    {
        return match ($gateway) {
            'midtrans' => new Gateways\MidtransGateway(
                $settings['midtrans_server_key'] ?? '',
                ($settings['midtrans_is_production'] ?? '0') === '1'
            ),
            'xendit' => new Gateways\XenditGateway(
                $settings['xendit_secret_key'] ?? '',
                $settings['xendit_callback_token'] ?? ''
            ),
            'tripay' => new Gateways\TripayGateway(
                $settings['tripay_api_key'] ?? '',
                $settings['tripay_private_key'] ?? '',
                $settings['tripay_merchant_code'] ?? '',
                ($settings['tripay_is_production'] ?? '0') === '1'
            ),
            default => null,
        };
    }

    // ─── WhatsApp ───────────────────────────────────────────────────────────

    public function sendExpiryReminder(
        PaymentCustomer $customer,
        PaymentTransaction $tx,
        string $expiryDisplay,
        array $settings
    ): bool {
        if (empty($settings['wablas_token']) || empty($customer->phone)) {
            return false;
        }

        $wa = new WablasApi($settings['wablas_domain'] ?? 'solo.wablas.com', $settings['wablas_token']);
        $appUrl = rtrim($settings['app_url'] ?? config('app.url'), '/');
        $landingUrl = $appUrl.'/pay?token='.urlencode($tx->token);

        $msg = $this->buildReminderMessage(
            $settings['wa_message_template'] ?? '',
            $tx->ppp_username,
            $customer->active_profile ?: $tx->package_name,
            $expiryDisplay,
            'Rp',
            number_format((float) $customer->amount, 0, ',', '.'),
            $landingUrl
        );

        $result = $wa->send($customer->phone, $msg);

        return $result['success'] ?? false;
    }

    // ─── Anti-spam / audit log ──────────────────────────────────────────────

    public function wasNotifiedToday(string $routerSession, string $username): bool
    {
        return PaymentNotificationLog::where('router_session', $routerSession)
            ->where('ppp_username', $username)
            ->whereDate('sent_at', today())
            ->exists();
    }

    public function logNotification(
        string $routerSession,
        string $username,
        string $phone,
        string $type,
        ?int $daysBefore,
        ?int $transactionId
    ): void {
        PaymentNotificationLog::create([
            'router_session' => $routerSession,
            'ppp_username' => $username,
            'phone' => $phone,
            'type' => $type,
            'days_before' => $daysBefore,
            'transaction_id' => $transactionId,
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    // ─── RouterOS date parsing ──────────────────────────────────────────────

    /** Parse RouterOS next-run field (e.g. "may/16/2026 14:30:00") → Unix ts. */
    public function parseRouterOsDate(string $dateStr): ?int
    {
        if (empty($dateStr)) {
            return null;
        }
        $ts = strtotime($dateStr);

        return ($ts !== false && $ts > 0) ? $ts : null;
    }

    // ─── Message templates ──────────────────────────────────────────────────

    private function buildReminderMessage(
        string $template, string $name, string $profile,
        string $expiryDate, string $currency, string $amount, string $paymentUrl
    ): string {
        if (empty($template)) {
            $template = "Halo *{name}*,\n\nPaket WiFi Anda (*{profile}*) akan berakhir pada *{expiry_date}*.\n\n"
                ."Silakan bayar untuk memperpanjang:\n{currency} {amount}\nLink: {payment_url}";
        }

        return str_replace(
            ['{name}', '{profile}', '{expiry_date}', '{currency}', '{amount}', '{payment_url}'],
            [$name, $profile, $expiryDate, $currency, $amount, $paymentUrl],
            $template
        );
    }

    private function buildSuccessMessage(string $template, PaymentTransaction $tx, ?PaymentCustomer $customer, array $settings): string
    {
        if (empty($template)) {
            $template = "Halo *{name}*, pembayaran berhasil!\n\nPaket *{profile}* aktif.\nJumlah: {currency} {amount}\n\nTerima kasih.";
        }

        return str_replace(
            ['{name}', '{username}', '{profile}', '{currency}', '{amount}'],
            [
                $tx->ppp_username,
                $tx->ppp_username,
                $tx->package_name ?: ($customer?->active_profile ?? ''),
                'Rp',
                number_format((float) $tx->amount, 0, ',', '.'),
            ],
            $template
        );
    }
}
