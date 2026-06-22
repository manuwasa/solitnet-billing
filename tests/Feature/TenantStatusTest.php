<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * TenantStatus enum cast on the subscription gate (Tenant::accessBlocked / isActive /
 * isSuspended) and the EnsureTenantActive middleware that blocks suspended/expired tenants.
 */
class TenantStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_blocked_logic_with_enum_cast(): void
    {
        $active = $this->makeTenant(); // active, active_until in the future
        $this->assertFalse($active->accessBlocked());
        $this->assertTrue($active->isActive());
        $this->assertFalse($active->isSuspended());

        $suspended = $this->makeTenant(['status' => 'suspended']);
        $this->assertTrue($suspended->accessBlocked());
        $this->assertTrue($suspended->isSuspended());

        $trialExpired = $this->makeTenant([
            'status' => 'trial', 'trial_ends_at' => now()->subDay(), 'active_until' => null,
        ]);
        $this->assertTrue($trialExpired->accessBlocked());

        $expired = $this->makeTenant(['status' => 'active', 'active_until' => now()->subDay()]);
        $this->assertTrue($expired->accessBlocked());
        $this->assertFalse($expired->isActive(), 'active status but past active_until is not "active"');
    }

    public function test_suspended_tenant_staff_are_redirected_from_the_panel(): void
    {
        $tenant = $this->makeTenant(['status' => 'suspended']);
        $user = User::create([
            'name' => 'Staff', 'email' => Str::random(8).'@example.com', 'password' => 'secret',
        ]);
        $user->tenant_id = $tenant->id;
        $user->save();

        // /account sits behind auth + tenant + tenant.active; a suspended tenant is bounced.
        $this->actingAs($user)
            ->get('/account')
            ->assertRedirect(route('tenant.blocked'));
    }
}
