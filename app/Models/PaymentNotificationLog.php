<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit trail of WhatsApp sends; also drives anti-spam (one reminder/customer/day).
 * Port of the legacy `payment_notification_log` table.
 */
class PaymentNotificationLog extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $table = 'payment_notification_log';

    protected $fillable = [
        'router_session', 'ppp_username', 'phone', 'type',
        'days_before', 'transaction_id', 'status', 'sent_at',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }
}
