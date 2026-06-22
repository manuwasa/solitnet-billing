<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NetworkNode extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name', 'type', 'lat', 'lng', 'address',
        'parent_id', 'router_session', 'ppp_username', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'lat'       => 'float',
            'lng'       => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(NetworkNode::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(NetworkNode::class, 'parent_id');
    }

    /** Human-readable type label. */
    public function typeLabel(): string
    {
        return match($this->type) {
            'olt'      => 'OLT',
            'odc'      => 'ODC',
            'odp'      => 'ODP',
            'tower'    => 'Tower',
            'customer' => 'Customer',
            default    => 'Other',
        };
    }
}
