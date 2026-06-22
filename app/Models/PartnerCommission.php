<?php

namespace App\Models;

use App\Enums\CommissionStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerCommission extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'partner_id', 'payment_transaction_id',
        'amount', 'type', 'note', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CommissionStatus::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
