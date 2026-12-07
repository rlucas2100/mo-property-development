<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A record that a visitor made a cookie choice (no name, no IP address). */
class CookiePreference extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'analytics' => 'boolean',
        ];
    }
}
