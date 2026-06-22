<?php

namespace App\Http\Controllers;

use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Public self-signup for new ISPs. Creates a trial tenant + its first admin,
 * then logs the admin in. Trial length is 14 days; afterwards EnsureTenantActive
 * blocks access until a platform invoice is paid.
 */
class TenantRegistrationController extends Controller
{
    private const TRIAL_DAYS = 14;

    public function create()
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        return view('auth.register', compact('plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:150',
            'owner_name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'plan_id' => 'required|exists:plans,id',
        ]);

        // Plan must be active and public.
        $plan = Plan::where('id', $data['plan_id'])->where('is_active', true)->firstOrFail();

        $tenant = Tenant::create([
            'name' => $data['company_name'],
            'slug' => Str::slug($data['company_name']).'-'.Str::lower(Str::random(4)),
            'plan_id' => $plan->id,
            'status' => TenantStatus::Trial,
            'trial_ends_at' => now()->addDays(self::TRIAL_DAYS),
            'owner_name' => $data['owner_name'],
            'owner_email' => $data['email'],
            'owner_phone' => $data['phone'] ?? null,
        ]);

        $user = new User;
        $user->name = $data['owner_name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->tenant_id = $tenant->id;
        $user->save();
        $user->assignRole('admin');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('ok', "Selamat datang, {$tenant->name}! Masa trial Anda ".self::TRIAL_DAYS.' hari.');
    }
}
