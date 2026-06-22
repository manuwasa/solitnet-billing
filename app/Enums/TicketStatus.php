<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Support ticket lifecycle (tickets.status). values() backs the status-change whitelist.
 */
enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Closed = 'closed';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn ($c) => $c->value, self::cases());
    }
}
