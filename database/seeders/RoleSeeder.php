<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Roles mirror the planned access tiers.
        foreach (['super_admin', 'admin', 'operator', 'partner', 'customer'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // Default super-admin. Change the password after first login.
        $admin = User::firstOrCreate(
            ['email' => 'admin@solitnet.local'],
            ['name' => 'Administrator', 'password' => Hash::make('password')]
        );
        $admin->syncRoles('admin');
    }
}
