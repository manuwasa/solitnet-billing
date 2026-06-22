<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'router_session', 'ppp_username', 'customer_name', 'customer_phone',
        'subject', 'message', 'status', 'priority', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'closed_at' => 'datetime',
        ];
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }
}
