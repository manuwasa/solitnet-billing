<?php

namespace App\Models;

use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = [
        'name', 'slug', 'plan_id', 'status',
        'trial_ends_at', 'active_until',
        'owner_name', 'owner_email', 'owner_phone', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'trial_ends_at' => 'datetime',
            'active_until' => 'datetime',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices()
    {
        return $this->hasMany(TenantInvoice::class);
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active
            && (! $this->active_until || $this->active_until->isFuture());
    }

    public function isSuspended(): bool
    {
        return $this->status === TenantStatus::Suspended;
    }

    /** True when the tenant's staff should be blocked from the panel (suspended/expired). */
    public function accessBlocked(): bool
    {
        if ($this->status === TenantStatus::Suspended) {
            return true;
        }
        if ($this->status === TenantStatus::Trial && $this->trial_ends_at && $this->trial_ends_at->isPast()) {
            return true;
        }
        if ($this->active_until && $this->active_until->isPast()) {
            return true;
        }

        return false;
    }
}
