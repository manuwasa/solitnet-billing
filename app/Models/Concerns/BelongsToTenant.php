<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Services\Tenancy;

/**
 * Makes a model tenant-scoped:
 *  - every query is filtered by the active tenant (TenantScope)
 *  - tenant_id is auto-filled on create from the active tenant
 *
 * Apply to all tenant-owned data models. NOT applied to User (auth must stay
 * unscoped); User tenant handling is done explicitly in its controller.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (is_null($model->tenant_id)) {
                $tenantId = app(Tenancy::class)->id();
                if ($tenantId !== null) {
                    $model->tenant_id = $tenantId;
                }
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
