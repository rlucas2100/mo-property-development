<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Room extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'available_from' => 'date',
            'bills_included' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'photoable')->orderBy('sort_order')->orderBy('id');
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function currentTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class)->whereIn('status', ['active', 'ending'])->latestOfMany('starts_on');
    }

    /** The most a deposit may be: 5 weeks' rent (Tenant Fees Act 2019, rent under £50,000 a year). */
    public function maxDeposit(): int
    {
        return (int) floor($this->rent_pcm * 12 / 52 * 5);
    }

    /** The most a holding deposit may be: 1 week's rent. */
    public function maxHoldingDeposit(): int
    {
        return (int) floor($this->rent_pcm * 12 / 52);
    }
}
