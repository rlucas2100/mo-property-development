<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'right_to_rent_checked_on' => 'date',
            'right_to_rent_expires_on' => 'date',
            'is_sample' => 'boolean',
        ];
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class)->latest('starts_on');
    }

    public function currentTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class)->whereIn('status', ['upcoming', 'active', 'ending'])->latestOfMany('starts_on');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->latest('received_at');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
