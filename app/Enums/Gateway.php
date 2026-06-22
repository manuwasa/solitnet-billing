<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Payment gateway identifiers. Single source of truth for the gateway whitelist
 * (PaymentController) and the factory (BillingService::makeGateway), so the two
 * lists can't drift. "manual" is a valid choice but has no online integration.
 */
enum Gateway: string
{
    case Midtrans = 'midtrans';
    case Xendit = 'xendit';
    case Tripay = 'tripay';
    case Manual = 'manual';

    /** Gateways that have an online integration (everything except Manual). */
    public static function onlineValues(): array
    {
        return [self::Midtrans->value, self::Xendit->value, self::Tripay->value];
    }
}
