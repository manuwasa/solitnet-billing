<?php

namespace App\Support;

use App\Models\Plan;
use App\Models\Router;
use App\Models\PaymentCustomer;

/**
 * Plan enforcement helper for the current tenant.
 *
 * Resolves the logged-in user's tenant plan and answers feature/limit questions.
 * When there is no tenant (super_admin) there is no plan → everything is allowed.
 * The internal tenant's plan grants all features with null (unlimited) limits, so
 * single-tenant installs are never restricted.
 */
class Feature
{
    /**
     * Resolve fresh each call (no static cache) so a long-running queue worker can't
     * reuse one tenant's plan for another. The user's `tenant` + `plan` relations are
     * cached on the model instance per request, so repeated calls stay cheap.
     */
    public static function plan(): ?Plan
    {
        $user = auth()->user();
        return ($user && $user->tenant_id) ? optional($user->tenant)->plan : null;
    }

    /** Does the current tenant's plan grant this feature? (true when no plan = super_admin) */
    public static function has(string $feature): bool
    {
        $plan = self::plan();
        if (! $plan) {
            return true;
        }
        return in_array($feature, $plan->features ?? [], true);
    }

    public static function routerLimit(): ?int
    {
        return self::plan()?->max_routers;   // null = unlimited / no plan
    }

    public static function customerLimit(): ?int
    {
        return self::plan()?->max_customers;
    }

    /** Can the current tenant add another router? */
    public static function canAddRouter(): bool
    {
        $limit = self::routerLimit();
        return $limit === null || Router::count() < $limit;
    }

    /** Can the current tenant add another billing customer? */
    public static function canAddCustomer(): bool
    {
        $limit = self::customerLimit();
        return $limit === null || PaymentCustomer::count() < $limit;
    }
}
