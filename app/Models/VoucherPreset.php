<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class VoucherPreset extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name', 'server', 'profile', 'qty', 'user_mode', 'userl',
        'prefix', 'char_type', 'timelimit', 'datalimit', 'mbgb', 'comment',
    ];
}
