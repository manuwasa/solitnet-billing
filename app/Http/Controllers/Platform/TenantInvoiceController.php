<?php

namespace App\Http\Controllers\Platform;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantInvoice;
use App\Services\TenantBillingService;
use Illuminate\Http\Request;

class TenantInvoiceController extends Controller
{
    public function __construct(private TenantBillingService $billing) {}

    /** Create a pending invoice for a tenant's next period. */
    public function store(Request $request, Tenant $tenant)
    {
        $plan = $tenant->plan;
        if (! $plan) {
            return back()->with('err', 'Tenant belum punya paket.');
        }

        // Period starts when the current subscription ends (or now if already expired).
        $start = ($tenant->active_until && $tenant->active_until->isFuture())
            ? $tenant->active_until->copy()
            : now();
        $end = $plan->billing_period === 'yearly'
            ? $start->copy()->addYear()
            : $start->copy()->addMonth();

        $invoice = TenantInvoice::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'amount' => $request->input('amount', $plan->price),
            'period_start' => $start,
            'period_end' => $end,
            'status' => InvoiceStatus::Pending,
            'method' => 'manual',
        ]);

        return back()->with('ok', 'Invoice dibuat: Rp '.number_format((float) $invoice->amount, 0, ',', '.')
            .' untuk periode s/d '.$end->format('d/m/Y').'.');
    }

    /** Mark an invoice paid (manual confirmation) → extend tenant subscription. */
    public function markPaid(TenantInvoice $invoice)
    {
        if ($invoice->status === InvoiceStatus::Paid) {
            return back()->with('err', 'Invoice sudah lunas.');
        }

        $this->billing->markPaid($invoice);

        return back()->with('ok', "Invoice lunas. {$invoice->tenant->name} aktif s/d "
            .$invoice->period_end->format('d/m/Y').'.');
    }

    /** Cancel/delete a pending invoice. */
    public function destroy(TenantInvoice $invoice)
    {
        if ($invoice->status === InvoiceStatus::Paid) {
            return back()->with('err', 'Invoice lunas tidak bisa dihapus.');
        }
        $invoice->delete();

        return back()->with('ok', 'Invoice dibatalkan.');
    }
}
