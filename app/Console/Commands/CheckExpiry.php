<?php

namespace App\Console\Commands;

use App\Models\PaymentCustomer;
use App\Models\PaymentSetting;
use App\Models\Router;
use App\Services\BillingService;
use App\Services\RouterOsService;
use App\Services\Tenancy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Daily expiry check — port of api/check_expiry.php.
 * For each router, checks all PPP secrets that have a PaymentCustomer record,
 * isolirs expired users, and sends WA reminders within the notify window.
 *
 * Schedule: daily via cPanel cron → `php artisan billing:check-expiry`
 * Or: public route /api/check-expiry?cron_key=XXX
 */
class CheckExpiry extends Command
{
    protected $signature = 'billing:check-expiry {--dry-run : Simulate without making changes}';

    protected $description = 'Check PPPoE expiry, auto-isolir, and send WA reminders';

    public function __construct(private BillingService $billing)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $dry = $this->option('dry-run');
        $tenancy = app(Tenancy::class);
        $sent = $skipped = $errors = 0;

        // Routers across ALL tenants (no scope set here). Each router is processed
        // under its own tenant context so settings/customers/transactions stay isolated.
        foreach (Router::where('is_active', true)->get() as $router) {
            $tenancy->set($router->tenant_id);

            $settings = PaymentSetting::allSettings();
            $notifyDays = (int) ($settings['notify_days_before'] ?? 3);
            $defaultGw = $settings['default_gateway'] ?? 'midtrans';
            $isolirProfile = trim($settings['isolir_profile'] ?? 'isolir');

            $ros = app(RouterOsService::class);
            if (! $ros->connectRouter($router)) {
                Log::warning('cron.expiry.router_unreachable', ['router' => $router->id, 'tenant' => $router->tenant_id]);
                $this->warn("Cannot connect to router: {$router->session_name}");
                $errors++;

                continue;
            }

            // try/finally guarantees the socket is closed even if a comm() throws mid-loop.
            try {
                $secrets = $ros->comm('/ppp/secret/print');
                if (empty($secrets)) {
                    continue;
                }

                foreach ($secrets as $secret) {
                    $username = $secret['name'] ?? '';
                    if (empty($username)) {
                        continue;
                    }

                    $customer = PaymentCustomer::where('router_session', (string) $router->id)
                        ->where('ppp_username', $username)
                        ->first();

                    if (! $customer || empty($customer->phone)) {
                        $skipped++;

                        continue;
                    }

                    // Look up per-user scheduler (named after username)
                    $schedulers = $ros->comm('/system/scheduler/print', ['?name' => $username]);
                    if (empty($schedulers[0])) {
                        $skipped++;

                        continue;
                    }

                    $sch = $schedulers[0];
                    $disabled = $sch['disabled'] ?? 'false';
                    $nextRun = $sch['next-run'] ?? $sch['next-run-time'] ?? '';

                    if ($disabled === 'true') {
                        $daysLeft = 0;
                    } else {
                        $expiryTs = $this->billing->parseRouterOsDate($nextRun);
                        if (! $expiryTs) {
                            $skipped++;

                            continue;
                        }
                        $daysLeft = (int) ceil(($expiryTs - time()) / 86400);
                    }

                    // Auto-isolir if expired
                    if ($daysLeft <= 0 && ! empty($isolirProfile)) {
                        $customerIsolir = $customer->isolir_profile ?: $isolirProfile;
                        if (! $dry) {
                            $this->billing->isolirUser($ros, $username, $customerIsolir);
                        }
                        $this->line("[ISOLIR] {$username} → {$customerIsolir}");
                    }

                    // Skip if outside notify window
                    if ($daysLeft > $notifyDays) {
                        $skipped++;

                        continue;
                    }

                    // Anti-spam: skip if already notified today
                    if ($this->billing->wasNotifiedToday((string) $router->id, $username)) {
                        $skipped++;
                        $this->line("[SKIP] Already notified today: {$username}");

                        continue;
                    }

                    // Get or create a pending transaction
                    $tx = $this->billing->getOrCreateTransaction(
                        (string) $router->id,
                        $username,
                        $customer->active_profile ?: ($secret['profile'] ?? ''),
                        (float) $customer->amount,
                        $defaultGw
                    );

                    // Create payment URL if not yet set
                    if (empty($tx->payment_url) && ! $dry) {
                        $url = $this->billing->createGatewayUrl($tx, $customer, $settings);
                        if ($url) {
                            $tx->payment_url = $url;
                            $tx->save();
                        }
                    }

                    $expiryDisplay = $daysLeft === 0
                        ? 'hari ini (sudah kadaluarsa)'
                        : ($disabled === 'true' ? 'sudah kadaluarsa' : date('d/m/Y', $this->billing->parseRouterOsDate($nextRun) ?? time()));

                    if (! $dry) {
                        $ok = $this->billing->sendExpiryReminder($customer, $tx, $expiryDisplay, $settings);
                        if ($ok) {
                            $this->billing->logNotification(
                                (string) $router->id, $username, $customer->phone,
                                'expiry_reminder', $daysLeft, $tx->id
                            );
                            $sent++;
                            $this->line("[SENT] {$username} ({$customer->phone}) — {$daysLeft} days left");
                        } else {
                            $errors++;
                            $this->line("[FAIL] {$username} — WA send failed");
                        }
                    } else {
                        $this->line("[DRY] Would notify {$username} ({$customer->phone}) — {$daysLeft} days left");
                        $sent++;
                    }
                }
            } catch (\Throwable $e) {
                Log::error('cron.expiry.router_error', ['router' => $router->id, 'error' => $e->getMessage()]);
                $errors++;
            } finally {
                $ros->disconnect();
            }
        }

        $tenancy->forget();

        $this->info("Done — sent: {$sent}, skipped: {$skipped}, errors: {$errors}");

        return self::SUCCESS;
    }
}
