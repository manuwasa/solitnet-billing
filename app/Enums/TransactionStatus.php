<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle of a customer payment (payment_transactions.status).
 * Single source of truth — replaces the 'pending'/'paid'/'expired'/'failed' magic strings
 * so a typo can't silently mis-filter revenue. Read the backing string via ->value
 * (e.g. in Blade: $tx->status->value).
 */
enum TransactionStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Expired = 'expired';
    case Failed = 'failed';
}
