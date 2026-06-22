<?php

namespace App\Models;

use App\Enums\CommissionStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'name', 'email', 'phone',
        'area', 'commission_pct', 'balance', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'commission_pct' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(PartnerCustomer::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(PartnerCommission::class);
    }

    public function pendingBalance(): float
    {
        return (float) $this->commissions()->where('status', CommissionStatus::Pending)->sum('amount');
    }
}
