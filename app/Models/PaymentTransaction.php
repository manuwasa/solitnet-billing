<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One payment attempt/order. Port of the legacy `payment_transactions` table.
 */
class PaymentTransaction extends Model
{
    use BelongsToTenant;

    public $timestamps = false; // legacy table only has created_at

    protected $fillable = [
        'order_id', 'router_session', 'router_id', 'ppp_username', 'package_name',
        'amount', 'gateway', 'payment_url', 'token', 'status',
        'paid_at', 'expired_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'router_id' => 'integer',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** The router this transaction belongs to (FK; replaces Router::find((int) $router_session)). */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
