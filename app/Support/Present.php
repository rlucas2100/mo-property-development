<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Photo;
use App\Models\Place;
use App\Models\Property;
use App\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Shapes for the public pages: only what visitors may see (never the real address). */
final class Present
{
    public static function card(Property $p): array
    {
        $p->loadMissing(['area', 'rooms', 'photos']);
        $cover = $p->photos->first();

        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'name' => $p->name,
            'headline' => $p->headline,
            'summary' => $p->summary,
            'url' => route('properties.show', $p),
            'region' => $p->area?->region,
            'area' => $p->area ? ['name' => $p->area->name, 'url' => route('areas.show', $p->area)] : null,
            'letType' => $p->let_type,
            'letTypeLabel' => $p->letTypeLabel(),
            // A whole home that also takes short stays, and whether they can be booked now (not while it's let by the month).
            'flexible' => $p->isFlexible(),
            'shortStays' => $p->openForShortStays(),
            'nightly' => $p->isFlexible() && $p->nightly_from ? ['amount' => $p->nightly_from, 'label' => Money::format($p->nightly_from)] : null,
            'propertyType' => Catalog::label(Catalog::PROPERTY_TYPES, $p->property_type),
            'bedrooms' => $p->bedrooms,
            'bathrooms' => $p->bathrooms,
            'maxGuests' => $p->max_guests,
            'price' => self::price($p),
            'availability' => self::availability($p),
            'billsIncluded' => $p->bills_included,
            'locationLabel' => $p->location_label,
            'features' => array_slice($p->features ?? [], 0, 3),
            'image' => $cover ? $cover->toImage('(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw', 960) : null,
            'art' => $p->placeholder_art,
            'lat' => $p->public_lat,
            'lng' => $p->public_lng,
        ];
    }

    /** ['amount' => pence, 'label' => 'from £800', 'per' => 'a month'] */
    public static function price(Property $p): ?array
    {
        if ($p->let_type === 'short_stay') {
            return $p->nightly_from ? ['amount' => $p->nightly_from, 'label' => 'From '.Money::format($p->nightly_from), 'per' => 'a night'] : null;
        }

        $amount = $p->rentFrom();
        if (! $amount) {
            return null;
        }

        return ['amount' => $amount, 'label' => ($p->let_type === 'rooms' ? 'From ' : '').Money::format($amount), 'per' => $p->let_type === 'rooms' ? 'a month per room' : 'a month'];
    }

    /** ['state' => available|soon|let|stay, 'label' => '2 rooms available'] */
    public static function availability(Property $p): array
    {
        if ($p->let_type === 'short_stay') {
            return ['state' => $p->availability === 'unavailable' ? 'let' : 'stay', 'label' => $p->availability === 'unavailable' ? 'Not taking bookings' : 'Taking bookings'];
        }

        if ($p->let_type === 'rooms') {
            $available = $p->rooms->where('availability', 'available');
            if ($available->isNotEmpty()) {
                $from = $available->pluck('available_from')->filter()->min();
                $count = $available->count();
                $label = $count.' '.($count === 1 ? 'room' : 'rooms').' available';

                return ['state' => 'available', 'label' => $from && $from->isFuture() ? $label.' from '.self::date($from) : $label.' now'];
            }

            $soon = $p->rooms->pluck('available_from')->filter(fn ($d) => $d?->isFuture())->min();

            return $soon
                ? ['state' => 'soon', 'label' => 'A room comes free on '.self::date($soon)]
                : ['state' => 'let', 'label' => 'All rooms let'];
        }

        return match ($p->availability) {
            'available' => ['state' => 'available', 'label' => $p->available_from?->isFuture() ? 'Available from '.self::date($p->available_from) : 'Available now'],
            'coming_soon', 'reserved' => ['state' => 'soon', 'label' => $p->available_from ? 'Available from '.self::date($p->available_from) : 'Coming soon'],
            default => ['state' => 'let', 'label' => 'Let at the moment'],
        };
    }

    public static function room(Room $room, Property $property): array
    {
        $room->loadMissing('photos');

        $state = match (true) {
            $room->availability === 'available' => 'available',
            $room->availability === 'reserved' => 'soon',
            $room->available_from?->isFuture() => 'soon',
            default => 'let',
        };

        $label = match ($state) {
            'available' => $room->available_from?->isFuture() ? 'Available from '.self::date($room->available_from) : 'Available now',
            'soon' => $room->availability === 'reserved' ? 'Reserved' : 'Free from '.self::date($room->available_from),
            default => 'Let',
        };

        return [
            'id' => $room->id,
            'slug' => $room->slug,
            'name' => $room->name,
            'url' => route('rooms.show', [$property, $room]),
            'type' => Catalog::label(Catalog::ROOM_TYPES, $room->room_type),
            'size' => $room->size_sqm,
            'floor' => $room->floor,
            'description' => $room->description,
            'features' => $room->features ?? [],
            'rent' => $room->rent_pcm,
            'rentLabel' => Money::format($room->rent_pcm),
            'billsIncluded' => $room->bills_included,
            'availability' => ['state' => $state, 'label' => $label],
            'availableFrom' => $room->available_from?->toDateString(),
            'deposit' => $room->maxDeposit(),
            'holdingDeposit' => $room->maxHoldingDeposit(),
            'image' => $room->photos->first()?->toImage('(min-width: 768px) 33vw, 100vw', 480),
            'photos' => $room->photos->map(fn (Photo $ph) => $ph->toImage('(min-width: 1024px) 66vw, 100vw', 1600))->all(),
        ];
    }

    /** Places with how far they are from a point, nearest first within each group. */
    public static function places(Collection $places, ?float $lat = null, ?float $lng = null): array
    {
        return $places->map(function (Place $place) use ($lat, $lng) {
            $metres = $lat !== null && $lng !== null ? Geo::metres($lat, $lng, $place->lat, $place->lng) : null;

            return [
                'id' => $place->id,
                'name' => $place->name,
                'category' => $place->category,
                'categoryLabel' => Catalog::label(Catalog::PLACE_CATEGORIES, $place->category),
                'detail' => $place->detail,
                'lat' => $place->lat,
                'lng' => $place->lng,
                'url' => $place->url,
                'highlight' => $place->is_highlight,
                'metres' => $metres,
                'distance' => $metres !== null ? Geo::label($metres) : null,
                'walk' => $metres !== null && $metres <= 3000 ? Geo::walkMinutes($metres) : null,
                'links' => Geo::links($place->lat, $place->lng, $place->name),
            ];
        })->sortBy(fn ($p) => $p['metres'] ?? PHP_INT_MAX)->values()->all();
    }

    public static function area(Area $area): array
    {
        return [
            'id' => $area->id,
            'slug' => $area->slug,
            'name' => $area->name,
            'region' => $area->region,
            'tagline' => $area->tagline,
            'intro' => $area->intro,
            'url' => route('areas.show', $area),
            'hero' => $area->hero_image,
            'lat' => $area->lat,
            'lng' => $area->lng,
            'zoom' => $area->zoom,
        ];
    }

    public static function date(?CarbonInterface $date): string
    {
        if (! $date) {
            return '';
        }

        return $date->year === now()->year ? $date->format('j F') : $date->format('j F Y');
    }
}
