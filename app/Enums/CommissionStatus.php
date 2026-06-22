<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Payout state of a partner commission (partner_commissions.status).
 */
enum CommissionStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
}
