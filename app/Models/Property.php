<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'house_rules' => 'array',
            'lat' => 'float',
            'lng' => 'float',
            'public_lat' => 'float',
            'public_lng' => 'float',
            'available_from' => 'date',
            'ical_synced_at' => 'datetime',
            'has_lift' => 'boolean',
            'has_gas' => 'boolean',
            'bills_included' => 'boolean',
            'is_featured' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('sort_order')->orderBy('id');
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'photoable')->orderBy('sort_order')->orderBy('id');
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function compliance(): HasMany
    {
        return $this->hasMany(ComplianceItem::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    /** London homes let as a whole for short stays may only be let 90 nights a year without planning permission. */
    public function isLondon(): bool
    {
        return $this->area?->region === 'london';
    }

    public function isShortStay(): bool
    {
        return $this->let_type === 'short_stay';
    }

    /** Lowest monthly rent shown on cards: the cheapest available room, or the whole-home rent. */
    public function rentFrom(): ?int
    {
        if ($this->let_type === 'rooms') {
            $rooms = $this->relationLoaded('rooms') ? $this->rooms : $this->rooms()->get();
            $available = $rooms->whereIn('availability', ['available', 'reserved']);

            return ($available->isNotEmpty() ? $available : $rooms)->min('rent_pcm');
        }

        return $this->rent_pcm;
    }

    public function availableRoomCount(): int
    {
        $rooms = $this->relationLoaded('rooms') ? $this->rooms : $this->rooms()->get();

        return $rooms->where('availability', 'available')->count();
    }

    /** Compliance types this home needs, given what it is. */
    public function requiredCompliance(): array
    {
        $types = ['eicr', 'alarms', 'insurance', 'legionella'];

        if ($this->has_gas) {
            array_push($types, 'gas_safety', 'boiler_service');
        }
        if ($this->let_type !== 'rooms') {
            $types[] = 'epc';              // rooms in a shared house don't need their own EPC
        }
        if ($this->let_type === 'rooms' && $this->bedrooms >= 3) {
            array_push($types, 'hmo_licence', 'fire_risk');
        }
        if ($this->let_type === 'short_stay') {
            $types[] = 'fire_risk';        // holiday lets count as business premises for fire safety
        }
        if (str_contains(strtolower((string) $this->building), 'council')) {
            $types[] = 'lease_consent';
        }

        return array_values(array_intersect(array_keys(Catalog::COMPLIANCE), $types));
    }

    public function fullAddress(): string
    {
        return collect([$this->address_line_1, $this->address_line_2, $this->town, $this->postcode])
            ->filter()->implode(', ');
    }
}
