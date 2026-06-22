<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'price', 'billing_period',
        'max_routers', 'max_customers', 'features', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features'      => 'array',
            'is_active'     => 'boolean',
            'price'         => 'decimal:2',
            'max_routers'   => 'integer',
            'max_customers' => 'integer',
            'sort_order'    => 'integer',
        ];
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }

    /** True when this plan grants the given feature flag. */
    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }
}
