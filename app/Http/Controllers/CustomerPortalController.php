<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Concerns\ResolvesPublicTenant;
use App\Models\PaymentCustomer;
use App\Models\PaymentTransaction;
use App\Models\Ticket;
use App\Services\BillingService;
use App\Services\RouterOsService;
use App\Support\Phone;
use Illuminate\Http\Request;

/**
 * Customer self-service portal — login by username or phone (no password).
 * Session key: customer_portal = [customer_id, router_session, username, phone]
 */
class CustomerPortalController extends Controller
{
    use ResolvesPublicTenant;

    public function __construct(private BillingService $billing) {}

    // ─── Auth ────────────────────────────────────────────────────────────────

    public function showLogin(Request $request)
    {
        if (session('customer_portal')) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.login', ['t' => trim((string) $request->query('t', ''))]);
    }

    public function login(Request $request)
    {
        $request->validate(['query' => 'required|string|max:100']);

        // Scope the lookup to the ISP from ?t=<slug> (falls back to first ISP) so a
        // customer can't be matched to / logged into another tenant's account.
        $this->resolvePublicTenant($request);

        $q = trim($request->input('query'));

        // Match the phone in any stored format (08xxx / 628xxx). Group the OR so it stays
        // INSIDE the tenant scope (else AND/OR precedence would leak a match across tenants).
        $phones = Phone::candidates($q);
        $customer = PaymentCustomer::where(function ($w) use ($q, $phones) {
            $w->where('ppp_username', $q)
                ->orWhereIn('phone', $phones);
        })->first();

        if (! $customer) {
            return back()->withErrors(['query' => 'Username atau nomor HP tidak ditemukan. Hubungi admin jika belum terdaftar.']);
        }

        session(['customer_portal' => [
            'customer_id' => $customer->id,
            'tenant_id' => $customer->tenant_id,
            'router_session' => $customer->router_session,
            'username' => $customer->ppp_username,
            'phone' => $customer->phone,
        ]]);

        return redirect()->route('portal.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('customer_portal');

        return redirect()->route('portal.login')->with('info', 'Anda telah keluar dari portal.');
    }

    // ─── Authenticated pages ─────────────────────────────────────────────────

    public function dashboard()
    {
        [$customer, $ros, $isConnected] = $this->loadCustomerWithRouter();

        $currentProfile = null;
        $expiryTs = null;
        $expiryLabel = null;
        $daysLeft = null;
        $schedulerDisabled = false;

        if ($isConnected) {
            // Live profile from PPPoE secret
            $secrets = $ros->comm('/ppp/secret/print', ['?name' => $customer->ppp_username]);
            if (! empty($secrets[0])) {
                $currentProfile = $secrets[0]['profile'] ?? null;
            }

            // Expiry from scheduler (named after username)
            $schedulers = $ros->comm('/system/scheduler/print', ['?name' => $customer->ppp_username]);
            if (! empty($schedulers[0])) {
                $sch = $schedulers[0];
                $schedulerDisabled = ($sch['disabled'] ?? 'false') === 'true';
                $nextRun = $sch['next-run'] ?? $sch['next-run-time'] ?? '';
                if ($nextRun && ! $schedulerDisabled) {
                    $expiryTs = $this->billing->parseRouterOsDate($nextRun);
                    $daysLeft = $expiryTs ? (int) ceil(($expiryTs - time()) / 86400) : null;
                    $expiryLabel = $expiryTs ? date('d/m/Y', $expiryTs) : null;
                } elseif ($schedulerDisabled) {
                    $daysLeft = 0;
                    $expiryLabel = 'Sudah kadaluarsa';
                }
            }

            $ros->disconnect();
        }

        // Latest pending transaction (for Pay Now button)
        $pendingTx = PaymentTransaction::where('router_session', $customer->router_session)
            ->where('ppp_username', $customer->ppp_username)
            ->where('status', TransactionStatus::Pending)
            ->latest('created_at')
            ->first();

        // Last successful payment
        $lastPaid = PaymentTransaction::where('router_session', $customer->router_session)
            ->where('ppp_username', $customer->ppp_username)
            ->where('status', TransactionStatus::Paid)
            ->latest('paid_at')
            ->first();

        // Open ticket count
        $openTickets = Ticket::where(function ($q) use ($customer) {
            $q->where('ppp_username', $customer->ppp_username)
                ->orWhere('customer_phone', $customer->phone);
        })->whereIn('status', [TicketStatus::Open, TicketStatus::InProgress])->count();

        return view('portal.dashboard', compact(
            'customer', 'isConnected',
            'currentProfile', 'daysLeft', 'expiryLabel', 'schedulerDisabled',
            'pendingTx', 'lastPaid', 'openTickets'
        ));
    }

    public function history()
    {
        [$customer] = $this->loadCustomerWithRouter();

        $transactions = PaymentTransaction::where('router_session', $customer->router_session)
            ->where('ppp_username', $customer->ppp_username)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('portal.history', compact('customer', 'transactions'));
    }

    public function tickets()
    {
        [$customer] = $this->loadCustomerWithRouter();

        $tickets = Ticket::where(function ($q) use ($customer) {
            $q->where('ppp_username', $customer->ppp_username)
                ->orWhere('customer_phone', $customer->phone);
        })->latest()->paginate(10);

        return view('portal.tickets', compact('customer', 'tickets'));
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Returns [PaymentCustomer, RouterOsService|null, bool $connected].
     * The caller must call $ros->disconnect() when done if $connected.
     */
    private function loadCustomerWithRouter(): array
    {
        $info = session('customer_portal');
        $customer = PaymentCustomer::findOrFail($info['customer_id']);
        $router = $customer->router;

        $ros = null;
        $isConnected = false;

        if ($router) {
            $ros = app(RouterOsService::class);
            $isConnected = $ros->connectRouter($router);
        }

        return [$customer, $ros, $isConnected];
    }
}
