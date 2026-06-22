<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPublicTenant;
use App\Models\PaymentCustomer;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

/**
 * Public bill lookup — customer enters their username or phone number
 * and sees their current plan, due date, outstanding amount, and payment link.
 */
class CekTagihanController extends Controller
{
    use ResolvesPublicTenant;

    public function index(Request $request)
    {
        return view('public.cek_tagihan', ['t' => trim((string) $request->query('t', ''))]);
    }

    public function lookup(Request $request)
    {
        // Multi-tenant: scope the lookup to the ISP from ?t=<slug> (falls back to first ISP).
        $this->resolvePublicTenant($request);

        $query = trim((string) $request->input('query', ''));
        if (empty($query)) {
            return back()->with('err', 'Masukkan username atau nomor HP.');
        }

        // Search by username or phone — grouped so the OR stays inside the tenant
        // scope (AND/OR precedence would otherwise let a phone match leak cross-tenant).
        $phone62 = '62'.ltrim($query, '0');
        $customer = PaymentCustomer::where(function ($w) use ($query, $phone62) {
            $w->where('ppp_username', $query)
                ->orWhere('phone', $query)
                ->orWhere('phone', $phone62);
        })->first();

        if (! $customer) {
            return back()->withInput()->with('err', 'Data tidak ditemukan. Pastikan username atau nomor HP benar.');
        }

        // Latest pending or paid transaction
        $tx = PaymentTransaction::where('router_session', $customer->router_session)
            ->where('ppp_username', $customer->ppp_username)
            ->orderByDesc('created_at')
            ->first();

        $router = $customer->router;

        return view('public.cek_tagihan_result', compact('customer', 'tx', 'router'));
    }
}
