<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkshopSetting extends Model
{
    protected $fillable = [
        'is_open',
        'open_time',
        'close_time',
        'updated_by',
    ];

    protected $casts = [
        'is_open' => 'boolean',
    ];
}
