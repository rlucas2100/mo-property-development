<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enquiry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'move_in_on' => 'date',
            'check_in' => 'date',
            'check_out' => 'date',
            'preferred_times' => 'array',
            'details' => 'array',
            'is_sample' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function viewings(): HasMany
    {
        return $this->hasMany(Viewing::class);
    }

    /**
     * A landlord's home in a few words, such as "a 2-bedroom flat in Battersea, SW11".
     * Without the area for text alerts, which never carry addresses.
     */
    public function landlordHome(bool $withArea = true): ?string
    {
        $details = $this->details ?? [];
        if ($this->type !== 'landlord' || ! $details) {
            return null;
        }

        $type = isset($details['property_type']) ? strtolower(Catalog::label(Catalog::PROPERTY_TYPES, $details['property_type'])) : 'home';
        $bedrooms = isset($details['bedrooms']) ? (int) $details['bedrooms'] : null;
        $what = match (true) {
            $type === 'studio' || $bedrooms === null => $type,
            $bedrooms === 0 => 'studio '.$type,
            default => $bedrooms.'-bedroom '.$type,
        };
        $home = (in_array($bedrooms, [8, 11], true) && $type !== 'studio' ? 'an ' : 'a ').$what;

        return ! $withArea || empty($details['area']) ? $home : $home.' in '.$details['area'];
    }

    /** A landlord's answers, as label and value pairs for the admin. */
    public function landlordAnswers(): array
    {
        $details = $this->details ?? [];
        $homes = (int) ($details['homes'] ?? 1);

        return array_values(array_filter([
            isset($details['service']) ? ['label' => 'Help wanted', 'value' => Catalog::label(Catalog::AGENCY_SERVICES, $details['service'])] : null,
            $this->landlordHome() ? ['label' => 'The home', 'value' => ucfirst((string) $this->landlordHome())] : null,
            isset($details['situation']) ? ['label' => 'At the moment', 'value' => Catalog::label(Catalog::AGENCY_SITUATIONS, $details['situation'])] : null,
            $homes > 1 ? ['label' => 'Homes in all', 'value' => (string) $homes] : null,
        ]));
    }
}
