<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle of a tenant/ISP account (tenants.status). Single source of truth for the
 * status comparisons (Tenant model, subscription gate) and the validation whitelist.
 */
enum TenantStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Suspended = 'suspended';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn ($c) => $c->value, self::cases());
    }
}
