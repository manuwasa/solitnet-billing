<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle of a tenant subscription invoice (tenant_invoices.status).
 */
enum InvoiceStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
}
