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
            'flexible' => 'boolean',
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

    /** Homes guests can book for a few nights: short stays only, or whole homes that also take them. */
    public function scopeTakesShortStays(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('let_type', 'short_stay')
            ->orWhere(fn (Builder $whole) => $whole->where('let_type', 'whole')->where('flexible', true)));
    }

    /** London homes let as a whole for short stays may only be let 90 nights a year without planning permission. */
    public function isLondon(): bool
    {
        return $this->area?->region === 'london';
    }

    /** Short stays only, like the cottage. */
    public function isShortStay(): bool
    {
        return $this->let_type === 'short_stay';
    }

    /** A whole home rented by the month, or booked for short stays while nobody rents it by the month. */
    public function isFlexible(): bool
    {
        return $this->let_type === 'whole' && (bool) $this->flexible;
    }

    /** Can be booked for a few nights, so it has nightly prices, a booking calendar and London's 90-night limit. */
    public function takesShortStays(): bool
    {
        return $this->isShortStay() || $this->isFlexible();
    }

    /** Let room by room, so its rooms have their own pages. A home let as a whole keeps any rooms it had, out of sight. */
    public function letsRooms(): bool
    {
        return $this->let_type === 'rooms';
    }

    /** "Rooms to rent", "Whole home", "Monthly or short stays" or "Short stays". */
    public function letTypeLabel(): string
    {
        return $this->isFlexible() ? Catalog::FLEXIBLE : Catalog::label(Catalog::LET_TYPES, $this->let_type);
    }

    /** Short stays can be booked while it isn't let by the month. */
    public function openForShortStays(): bool
    {
        return $this->takesShortStays() && ! in_array($this->availability, ['let', 'unavailable'], true);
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
        if ($this->takesShortStays()) {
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
