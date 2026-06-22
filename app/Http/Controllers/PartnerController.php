<?php

namespace App\Http\Controllers;

use App\Enums\CommissionStatus;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\PartnerCustomer;
use App\Models\PaymentCustomer;
use App\Models\User;
use App\Services\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PartnerController extends Controller
{
    public function __construct(private Tenancy $tenancy) {}

    public function index()
    {
        $partners = Partner::withCount('customers')
            ->withSum(['commissions' => fn ($q) => $q->where('status', CommissionStatus::Pending)], 'amount')
            ->latest()
            ->paginate(25);

        return view('partners.index', compact('partners'));
    }

    public function create()
    {
        return view('partners.form');
    }

    public function store(Request $request)
    {
        $data = $this->validatePartner($request, isCreate: true);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            // Bind the partner login to the current tenant, else tenant_id stays null →
            // SetTenant/EnsureTenantActive no-op (gate bypass) and portal queries run unscoped.
            $user->tenant_id = $this->tenancy->id();
            $user->save();
            $user->assignRole('partner');

            Partner::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'area' => $data['area'] ?? null,
                'commission_pct' => $data['commission_pct'],
                'notes' => $data['notes'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);
        });

        return redirect()->route('partners.index')->with('ok', 'Partner berhasil ditambahkan.');
    }

    public function show(Partner $partner)
    {
        $partner->load('user');
        $customers = $partner->customers()->paginate(20);

        // Enrich with billing customer data (sargable grouped-OR, not a non-sargable CONCAT).
        $billingMap = PaymentCustomer::billingMapFor($customers->getCollection());

        $commissions = $partner->commissions()->latest()->paginate(15, ['*'], 'cpage');
        $pendingBalance = $partner->pendingBalance();
        $paidTotal = (float) $partner->commissions()->where('status', CommissionStatus::Paid)->sum('amount');

        return view('partners.show', compact(
            'partner', 'customers', 'billingMap', 'commissions', 'pendingBalance', 'paidTotal'
        ));
    }

    public function edit(Partner $partner)
    {
        return view('partners.form', compact('partner'));
    }

    public function update(Request $request, Partner $partner)
    {
        $data = $this->validatePartner($request, isCreate: false);

        DB::transaction(function () use ($data, $partner) {
            $partner->update([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'area' => $data['area'] ?? null,
                'commission_pct' => $data['commission_pct'],
                'notes' => $data['notes'] ?? null,
                'is_active' => $data['is_active'] ?? false,
            ]);

            if ($partner->user && ! empty($data['password'])) {
                $partner->user->update(['password' => Hash::make($data['password'])]);
            }
        });

        return redirect()->route('partners.show', $partner)->with('ok', 'Partner diperbarui.');
    }

    public function destroy(Partner $partner)
    {
        DB::transaction(function () use ($partner) {
            if ($partner->user) {
                $partner->user->delete();
            }
            $partner->delete();
        });

        return redirect()->route('partners.index')->with('ok', 'Partner dihapus.');
    }

    // ─── Customer assignment ──────────────────────────────────────────────────

    public function assignCustomer(Request $request, Partner $partner)
    {
        $data = $request->validate([
            'router_session' => 'required|string',
            'ppp_username' => 'required|string|max:100',
            'notes' => 'nullable|string|max:300',
        ]);

        PartnerCustomer::firstOrCreate(
            ['partner_id' => $partner->id, 'router_session' => $data['router_session'], 'ppp_username' => $data['ppp_username']],
            ['notes' => $data['notes'] ?? null]
        );

        return back()->with('ok', "Pelanggan {$data['ppp_username']} ditambahkan ke partner.");
    }

    public function removeCustomer(Partner $partner, PartnerCustomer $customer)
    {
        abort_if($customer->partner_id !== $partner->id, 403);
        $customer->delete();

        return back()->with('ok', 'Pelanggan dihapus dari partner.');
    }

    // ─── Commission management ────────────────────────────────────────────────

    public function markPaid(Partner $partner)
    {
        $count = $partner->commissions()->where('status', CommissionStatus::Pending)->update([
            'status' => CommissionStatus::Paid,
            'paid_at' => now(),
        ]);

        return back()->with('ok', "{$count} komisi ditandai lunas.");
    }

    public function addCommission(Request $request, Partner $partner)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0',
            'type' => 'required|in:manual,adjustment',
            'note' => 'nullable|string|max:300',
        ]);

        PartnerCommission::create([
            'partner_id' => $partner->id,
            'amount' => $data['amount'],
            'type' => $data['type'],
            'note' => $data['note'] ?? null,
            'status' => CommissionStatus::Pending,
        ]);

        $partner->increment('balance', $data['amount']);

        return back()->with('ok', 'Komisi manual ditambahkan.');
    }

    // ─── Helper ───────────────────────────────────────────────────────────────

    private function validatePartner(Request $request, bool $isCreate): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => $isCreate ? 'required|email|unique:users,email|unique:partners,email' : 'sometimes',
            'password' => $isCreate ? 'required|string|min:6' : 'nullable|string|min:6',
            'phone' => 'nullable|string|max:20',
            'area' => 'nullable|string|max:200',
            'commission_pct' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
