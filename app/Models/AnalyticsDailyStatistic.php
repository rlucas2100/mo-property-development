<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Visitor totals for one day, by one dimension (page, country, device...). */
class AnalyticsDailyStatistic extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'lat' => 'float',
            'lng' => 'float',
            'is_sample' => 'boolean',
        ];
    }
}
