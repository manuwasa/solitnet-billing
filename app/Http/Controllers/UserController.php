<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private Tenancy $tenancy) {}

    public function index()
    {
        $tenantId = $this->tenancy->id();

        $users = User::with('roles')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'operator']))
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::whereIn('name', ['admin', 'operator'])->pluck('name');
        return view('users.form', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role'     => ['required', Rule::in(['admin', 'operator'])],
        ]);

        $user = new User();
        $user->name      = $data['name'];
        $user->email     = $data['email'];
        $user->password  = Hash::make($data['password']);
        $user->tenant_id = $this->tenancy->id();   // bind new account to the current tenant
        $user->save();

        $user->assignRole($data['role']);

        return redirect()->route('users.index')->with('ok', "User {$user->name} berhasil dibuat.");
    }

    public function edit(User $user)
    {
        $this->authorizeTenant($user);
        $roles = Role::whereIn('name', ['admin', 'operator'])->pluck('name');
        return view('users.form', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeTenant($user);

        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:6|confirmed',
            'role'     => ['required', Rule::in(['admin', 'operator'])],
        ]);

        $user->update([
            'name'  => $data['name'],
            'email' => $data['email'],
        ]);

        if (!empty($data['password'])) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        // Jangan ubah role diri sendiri
        if ($user->id !== auth()->id()) {
            $user->syncRoles($data['role']);
        }

        return redirect()->route('users.index')->with('ok', "User {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        $this->authorizeTenant($user);

        if ($user->id === auth()->id()) {
            return back()->with('err', 'Tidak bisa menghapus akun yang sedang digunakan.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')->with('ok', "User {$name} dihapus.");
    }

    /** Block cross-tenant access to a user record (User has no global scope). */
    private function authorizeTenant(User $user): void
    {
        $tenantId = $this->tenancy->id();
        abort_if($tenantId !== null && (int) $user->tenant_id !== (int) $tenantId, 404);
    }
}
