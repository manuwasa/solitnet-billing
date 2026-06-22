<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    /** All feature flags the UI can toggle. */
    public const FEATURES = ['hotspot', 'pppoe', 'reports_basic', 'payment_gateway', 'whatsapp', 'vouchers', 'tickets', 'inventory', 'api'];

    public function index()
    {
        $plans = Plan::orderBy('sort_order')->get();
        return view('platform.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('platform.plans.form', ['plan' => null, 'allFeatures' => self::FEATURES]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request, null);
        Plan::create($data);
        return redirect()->route('platform.plans.index')->with('ok', "Paket {$data['name']} dibuat.");
    }

    public function edit(Plan $plan)
    {
        return view('platform.plans.form', ['plan' => $plan, 'allFeatures' => self::FEATURES]);
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $this->validateData($request, $plan);
        $plan->update($data);
        return redirect()->route('platform.plans.index')->with('ok', "Paket {$plan->name} diperbarui.");
    }

    public function destroy(Plan $plan)
    {
        if ($plan->tenants()->exists()) {
            return back()->with('err', "Paket {$plan->name} masih dipakai tenant — tidak bisa dihapus.");
        }
        $name = $plan->name;
        $plan->delete();
        return back()->with('ok', "Paket {$name} dihapus.");
    }

    private function validateData(Request $request, ?Plan $plan): array
    {
        $data = $request->validate([
            'name'           => 'required|string|max:60',
            'price'          => 'required|numeric|min:0',
            'billing_period' => ['required', Rule::in(['monthly', 'yearly'])],
            'max_routers'    => 'nullable|integer|min:1',
            'max_customers'  => 'nullable|integer|min:1',
            'features'       => 'nullable|array',
            'features.*'     => Rule::in(self::FEATURES),
            'sort_order'     => 'nullable|integer|min:0',
        ]);

        $data['slug']       = $plan?->slug ?: Str::slug($data['name']) . '-' . Str::lower(Str::random(4));
        $data['features']   = $data['features'] ?? [];
        $data['is_active']  = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;
        // null = unlimited
        $data['max_routers']   = $data['max_routers'] ?? null;
        $data['max_customers'] = $data['max_customers'] ?? null;

        return $data;
    }
}
