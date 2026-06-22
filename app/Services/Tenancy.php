<?php

namespace App\Services;

/**
 * Holds the currently-active tenant id for the request/process lifecycle.
 * Bound as a singleton. The TenantScope reads id() to filter every query on
 * models using the BelongsToTenant trait.
 *
 * When id() is null (super_admin, console without context, public routes before
 * a tenant is resolved) the scope is a NO-OP — so those flows must set the tenant
 * explicitly where isolation matters (webhooks, cron, customer portal).
 */
class Tenancy
{
    private ?int $tenantId = null;

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function check(): bool
    {
        return $this->tenantId !== null;
    }

    public function set(?int $id): void
    {
        $this->tenantId = $id;
    }

    public function forget(): void
    {
        $this->tenantId = null;
    }

    /** Run a callback under a specific tenant, then restore the previous context. */
    public function runFor(?int $id, callable $callback)
    {
        $previous = $this->tenantId;
        $this->tenantId = $id;
        try {
            return $callback();
        } finally {
            $this->tenantId = $previous;
        }
    }

    /** Run a callback with NO tenant scope (sees all tenants), then restore. */
    public function runWithout(callable $callback)
    {
        return $this->runFor(null, $callback);
    }
}
