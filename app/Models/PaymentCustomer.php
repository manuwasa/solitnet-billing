<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Per-customer billing data not stored on the router (phone, price, profiles).
 * Port of the legacy `payment_customers` table.
 */
class PaymentCustomer extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'router_session', 'router_id', 'ppp_username', 'phone',
        'active_profile', 'isolir_profile', 'amount',
    ];

    protected function casts(): array
    {
        return ['router_id' => 'integer', 'amount' => 'decimal:2'];
    }

    /** The router this customer belongs to (FK; replaces Router::find((int) $router_session)). */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    /**
     * Billing records for a set of items carrying router_session + ppp_username,
     * keyed "router_session:ppp_username". Sargable (one grouped OR over the indexed
     * columns) and safe when $items is empty — avoids the N+1 / non-sargable CONCAT
     * patterns the partner pages used to have.
     */
    public static function billingMapFor(Collection $items): Collection
    {
        $items = $items->values();
        if ($items->isEmpty()) {
            return collect();
        }

        return static::where(function ($w) use ($items) {
            foreach ($items as $it) {
                $w->orWhere(function ($q) use ($it) {
                    $q->where('router_session', $it->router_session)
                        ->where('ppp_username', $it->ppp_username);
                });
            }
        })->get()->keyBy(fn ($c) => $c->router_session.':'.$c->ppp_username);
    }
}
