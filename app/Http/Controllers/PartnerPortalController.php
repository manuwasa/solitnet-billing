<?php

namespace App\Http\Controllers;

use App\Enums\CommissionStatus;
use App\Enums\TransactionStatus;
use App\Models\Partner;
use App\Models\PaymentCustomer;
use App\Models\PaymentTransaction;

/**
 * Partner self-service portal.
 * Partners log in via the standard /login route (they have a users row with role=partner).
 * After login, LoginController redirects them here.
 */
class PartnerPortalController extends Controller
{
    private function partner(): Partner
    {
        $partner = Partner::where('user_id', auth()->id())->firstOrFail();
        abort_if(! $partner->is_active, 403, 'Akun partner Anda tidak aktif.');

        return $partner;
    }

    public function dashboard()
    {
        $partner = $this->partner();
        $totalCustomers = $partner->customers()->count();
        $pendingBalance = $partner->pendingBalance();
        $paidTotal = (float) $partner->commissions()->where('status', CommissionStatus::Paid)->sum('amount');
        $recentCommissions = $partner->commissions()->latest()->take(5)->get();

        // Latest transactions for this partner's customers
        $usernames = $partner->customers()->pluck('ppp_username')->toArray();
        $recentTx = PaymentTransaction::whereIn('ppp_username', $usernames)
            ->where('status', TransactionStatus::Paid)
            ->latest('paid_at')
            ->take(5)
            ->get();

        return view('partner.dashboard', compact(
            'partner', 'totalCustomers', 'pendingBalance', 'paidTotal',
            'recentCommissions', 'recentTx'
        ));
    }

    public function customers()
    {
        $partner = $this->partner();
        $customers = $partner->customers()->paginate(20);

        // Enrich: last paid transaction per username
        $usernames = $customers->pluck('ppp_username')->toArray();
        $lastTxMap = PaymentTransaction::whereIn('ppp_username', $usernames)
            ->where('status', TransactionStatus::Paid)
            ->orderBy('paid_at', 'desc')
            ->get()
            ->unique('ppp_username')   // desc order → unique keeps the LATEST paid tx per user
            ->keyBy('ppp_username');

        // Billing data for all rows in one sargable query (was a per-row N+1 in the view).
        $billingMap = PaymentCustomer::billingMapFor($customers->getCollection());

        return view('partner.customers', compact('partner', 'customers', 'lastTxMap', 'billingMap'));
    }

    public function commissions()
    {
        $partner = $this->partner();
        $commissions = $partner->commissions()->latest()->paginate(25);
        $pendingBalance = $partner->pendingBalance();
        $paidTotal = (float) $partner->commissions()->where('status', CommissionStatus::Paid)->sum('amount');

        return view('partner.commissions', compact('partner', 'commissions', 'pendingBalance', 'paidTotal'));
    }
}
