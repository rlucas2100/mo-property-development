<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'facts' => 'array',
            'transport' => 'array',
            'lat' => 'float',
            'lng' => 'float',
            'is_published' => 'boolean',
        ];
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function places(): HasMany
    {
        return $this->hasMany(Place::class);
    }

    public function isLondon(): bool
    {
        return $this->region === 'london';
    }
}
