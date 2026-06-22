<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Models\TenantInvoice;
use App\Services\TenantBillingService;

/**
 * Tenant-facing subscription billing: an ISP views and pays its own invoices to
 * SolitNet. Reachable even when the tenant is suspended (so they can pay to
 * reactivate) — hence NOT behind the tenant.active gate.
 */
class TenantBillingController extends Controller
{
    public function __construct(private TenantBillingService $billing) {}

    public function index()
    {
        $tenant = auth()->user()?->tenant;
        abort_unless($tenant, 404);

        $invoices = $tenant->invoices()->latest()->get();

        return view('tenant.billing', compact('tenant', 'invoices'));
    }

    public function pay(TenantInvoice $invoice)
    {
        $tenant = auth()->user()?->tenant;
        abort_unless($tenant && (int) $invoice->tenant_id === (int) $tenant->id, 403);

        if ($invoice->status === InvoiceStatus::Paid) {
            return back()->with('err', 'Tagihan ini sudah lunas.');
        }

        $url = $this->billing->createPaymentUrl($invoice);
        if (! $url) {
            return back()->with('err', 'Gagal membuat link pembayaran. Hubungi SolitNet.');
        }

        return redirect()->away($url);
    }
}
