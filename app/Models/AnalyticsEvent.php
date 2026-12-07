<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One page view or action by a visitor who agreed to statistics. */
class AnalyticsEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'is_landing' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
            'is_sample' => 'boolean',
        ];
    }
}
