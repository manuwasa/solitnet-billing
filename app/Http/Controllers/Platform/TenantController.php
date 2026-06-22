<?php

namespace App\Http\Controllers\Platform;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\PaymentCustomer;
use App\Models\Plan;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function __construct(private Tenancy $tenancy) {}

    public function index()
    {
        $tenants = Tenant::with('plan')->withCount([])->orderBy('name')->get();

        // Per-tenant user count (User has no global scope, so count by column).
        $userCounts = User::selectRaw('tenant_id, count(*) as c')->groupBy('tenant_id')->pluck('c', 'tenant_id');

        return view('platform.tenants.index', compact('tenants', 'userCounts'));
    }

    public function create()
    {
        return view('platform.tenants.form', ['tenant' => null, 'plans' => Plan::orderBy('sort_order')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => 'nullable|string|max:80',
            'plan_id' => 'required|exists:plans,id',
            'status' => ['required', Rule::in(TenantStatus::values())],
            'active_until' => 'nullable|date',
            'owner_name' => 'nullable|string|max:150',
            'owner_phone' => 'nullable|string|max:30',
            // initial admin account for this tenant
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:6',
        ]);

        // Custom slug if given (must be unique), else auto from name.
        $slug = Str::slug($data['slug'] ?? '');
        if ($slug === '' || Tenant::where('slug', $slug)->exists()) {
            $slug = Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        }

        $tenant = Tenant::create([
            'name' => $data['name'],
            'slug' => $slug,
            'plan_id' => $data['plan_id'],
            'status' => $data['status'],
            'active_until' => $data['active_until'] ?? null,
            'owner_name' => $data['owner_name'] ?? null,
            'owner_email' => $data['admin_email'],
            'owner_phone' => $data['owner_phone'] ?? null,
        ]);

        // Create the tenant's first admin user.
        $user = new User;
        $user->name = $data['owner_name'] ?: $data['name'].' Admin';
        $user->email = $data['admin_email'];
        $user->password = Hash::make($data['admin_password']);
        $user->tenant_id = $tenant->id;
        $user->save();
        $user->assignRole('admin');

        return redirect()->route('platform.tenants.index')
            ->with('ok', "Tenant {$tenant->name} dibuat dengan admin {$user->email}.");
    }

    public function show(Tenant $tenant)
    {
        // Count this tenant's scoped data by entering its context.
        $counts = $this->tenancy->runFor($tenant->id, fn () => [
            'routers' => Router::count(),
            'customers' => PaymentCustomer::count(),
        ]);
        $counts['users'] = User::where('tenant_id', $tenant->id)->count();
        $admins = User::where('tenant_id', $tenant->id)->with('roles')->orderBy('name')->get();
        $invoices = $tenant->invoices()->latest()->take(12)->get();

        return view('platform.tenants.show', compact('tenant', 'counts', 'admins', 'invoices'));
    }

    public function edit(Tenant $tenant)
    {
        return view('platform.tenants.form', ['tenant' => $tenant, 'plans' => Plan::orderBy('sort_order')->get()]);
    }

    public function update(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => 'required|string|max:80',
            'plan_id' => 'required|exists:plans,id',
            'status' => ['required', Rule::in(TenantStatus::values())],
            'active_until' => 'nullable|date',
            'owner_name' => 'nullable|string|max:150',
            'owner_email' => 'nullable|email',
            'owner_phone' => 'nullable|string|max:30',
        ]);

        // Normalize slug; keep current if the new one collides with another tenant.
        $slug = Str::slug($data['slug']);
        if ($slug === '') {
            return back()->withInput()->with('err', 'Slug tidak boleh kosong.');
        }
        if ($slug !== $tenant->slug && Tenant::where('slug', $slug)->where('id', '!=', $tenant->id)->exists()) {
            return back()->withInput()->with('err', "Slug \"{$slug}\" sudah dipakai tenant lain.");
        }
        $data['slug'] = $slug;

        $tenant->update($data);

        return redirect()->route('platform.tenants.index')->with('ok', "Tenant {$tenant->name} diperbarui.");
    }

    public function setStatus(Request $request, Tenant $tenant)
    {
        $status = $request->input('status');
        if (! in_array($status, TenantStatus::values(), true)) {
            return back()->with('err', 'Status tidak valid.');
        }
        $tenant->update(['status' => $status]);

        return back()->with('ok', "Status {$tenant->name} → {$status}.");
    }

    public function destroy(Tenant $tenant)
    {
        if ($tenant->slug === 'solitnet') {
            return back()->with('err', 'Tenant utama tidak bisa dihapus.');
        }
        $hasData = $this->tenancy->runFor($tenant->id, fn () => Router::exists())
            || User::where('tenant_id', $tenant->id)->exists();
        if ($hasData) {
            return back()->with('err', "Tenant {$tenant->name} masih punya data (router/user) — suspend saja, jangan hapus.");
        }
        $name = $tenant->name;
        $tenant->delete();

        return back()->with('ok', "Tenant {$name} dihapus.");
    }
}
