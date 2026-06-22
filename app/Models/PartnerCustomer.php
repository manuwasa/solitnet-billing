<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerCustomer extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'partner_id', 'router_session', 'ppp_username', 'notes',
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function billingCustomer(): ?PaymentCustomer
    {
        return PaymentCustomer::where('router_session', $this->router_session)
            ->where('ppp_username', $this->ppp_username)
            ->first();
    }
}
