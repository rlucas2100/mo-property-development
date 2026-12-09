<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Photo;
use App\Models\Property;
use App\Support\Catalog;
use App\Support\Geo;
use App\Support\Present;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'region' => ['nullable', 'in:london,surrey'],
            'type' => ['nullable', 'in:rooms,whole,short_stay'],
        ]);

        $homes = Property::query()->published()->with(['area', 'rooms', 'photos'])
            ->when($filters['region'] ?? null, fn ($q, $region) => $q->whereHas('area', fn ($a) => $a->where('region', $region)))
            // Short stays include the whole homes that also take them; those show under whole homes too.
            ->when($filters['type'] ?? null, fn ($q, $type) => $type === 'short_stay' ? $q->takesShortStays() : $q->where('let_type', $type))
            ->orderBy('sort_order')->get();

        return Inertia::render('site/Homes', [
            'homes' => $homes->map(fn (Property $p) => Present::card($p))->values(),
            'filters' => ['region' => $filters['region'] ?? null, 'type' => $filters['type'] ?? null],
            'mode' => 'all',
        ])->withViewData('seo', Seo::make('Homes and rooms to rent', 'Rooms to rent in Clapham Junction and Hammersmith, flats by the Thames and in Hammersmith, family houses near the commons, flats in Clapham Junction to rent by the month or for short stays, and a Surrey Hills cottage.'));
    }

    public function shortStays(): Response
    {
        $homes = Property::query()->published()->takesShortStays()->with(['area', 'rooms', 'photos'])->orderBy('sort_order')->get();

        return Inertia::render('site/Homes', [
            'homes' => $homes->map(fn (Property $p) => Present::card($p))->values(),
            'filters' => ['region' => null, 'type' => 'short_stay'],
            'mode' => 'short_stays',
        ])->withViewData('seo', Seo::make('Short stays', 'Book a short stay in a flat near Clapham Junction station, minutes from Battersea Park and central London, or in a cosy cottage in the Surrey Hills, close to Box Hill and miles of walks.'));
    }

    public function show(Request $request, Property $property): Response
    {
        abort_unless($property->status === 'published' || $request->user(), 404);

        $property->load(['area.places', 'rooms.photos', 'photos']);
        $lat = $property->public_lat ?? $property->area?->lat;
        $lng = $property->public_lng ?? $property->area?->lng;
        $card = Present::card($property);

        $similar = Property::query()->published()->whereKeyNot($property->id)->with(['area', 'rooms', 'photos'])
            ->orderByRaw('let_type = ? desc', [$property->let_type])->orderBy('sort_order')->limit(3)->get();

        return Inertia::render('site/HomeDetail', [
            'home' => $card + [
                'description' => $property->description,
                'building' => $property->building,
                'receptions' => $property->receptions,
                'floorArea' => $property->floor_area_sqm,
                'floorLevel' => $property->floor_level,
                'hasLift' => $property->has_lift,
                'outdoorSpace' => $property->outdoor_space,
                'furnished' => Catalog::label(Catalog::FURNISHED, $property->furnished),
                'billsNote' => $property->bills_note,
                'council' => $property->council,
                'councilTaxBand' => $property->council_tax_band,
                'epcRating' => $property->epc_rating,
                'minNights' => $property->min_nights,
                'allFeatures' => $property->features ?? [],
                'houseRules' => $property->house_rules ?? [],
                'virtualTour' => $this->embeddable($property->virtual_tour_url),
                'video' => $this->embeddable($property->video_url),
                'deposit' => $property->let_type === 'whole' && $property->rent_pcm ? (int) floor($property->rent_pcm * 12 / 52 * 5) : null,
                'draft' => $property->status !== 'published',
            ],
            'photos' => $property->photos->map(fn (Photo $ph) => $ph->toImage('(min-width: 1024px) 66vw, 100vw', 1600))->values(),
            // A home let as a whole keeps the rooms it had when let room by room, but they aren't for rent on their own.
            'rooms' => $property->letsRooms() ? $property->rooms->map(fn ($room) => Present::room($room, $property))->values() : [],
            'area' => $property->area ? Present::area($property->area) + [
                'transport' => $property->area->transport ?? [],
            ] : null,
            'places' => $property->area ? Present::places($property->area->places, $lat, $lng) : [],
            'map' => $lat !== null && $lng !== null ? ['lat' => $lat, 'lng' => $lng, 'label' => $property->location_label ?? $property->name, 'links' => Geo::links($lat, $lng, $property->location_label ?? $property->name)] : null,
            'similar' => $similar->map(fn (Property $p) => Present::card($p))->values(),
        ])->withViewData('seo', Seo::make(
            $property->name.($property->area ? ', '.$property->area->name : ''),
            $property->headline.'. '.$property->summary,
            [$this->structuredData($property, $card, $lat, $lng), Seo::breadcrumbs([
                ['name' => 'Home', 'url' => route('home')],
                ['name' => 'Homes', 'url' => route('properties.index')],
                ['name' => $property->name, 'url' => route('properties.show', $property)],
            ])],
            $card['image']['src'] ?? null,
        ));
    }

    /** Only links from the virtual tour and video sites we allow in the page's security rules. */
    private function embeddable(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('~vimeo\.com/(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        foreach (config('site.frame_sources') as $source) {
            if (str_starts_with($url, $source.'/')) {
                return $url;
            }
        }

        return null;
    }

    private function structuredData(Property $property, array $card, ?float $lat, ?float $lng): array
    {
        $type = match ($property->property_type) {
            'house', 'cottage' => 'House',
            default => 'Apartment',
        };

        $data = [
            '@context' => 'https://schema.org',
            '@type' => $type,
            'name' => $property->name,
            'description' => $property->summary,
            'url' => route('properties.show', $property),
            'numberOfRooms' => $property->bedrooms + $property->receptions,
            'numberOfBedrooms' => $property->bedrooms,
            'numberOfBathroomsTotal' => $property->bathrooms,
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => $property->town ?? $property->area?->name, 'addressRegion' => $property->area?->region === 'surrey' ? 'Surrey' : 'London', 'addressCountry' => 'GB'],
            'amenityFeature' => collect($property->features ?? [])->map(fn ($f) => ['@type' => 'LocationFeatureSpecification', 'name' => $f, 'value' => true])->all(),
        ];

        if ($lat !== null && $lng !== null) {
            $data['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => round($lat, 3), 'longitude' => round($lng, 3)];
        }
        if ($card['image']) {
            $data['image'] = $card['image']['src'];
        }
        if ($card['price']) {
            $data['offers'] = [
                '@type' => 'Offer',
                'price' => number_format($card['price']['amount'] / 100, 2, '.', ''),
                'priceCurrency' => 'GBP',
                'availability' => $card['availability']['state'] === 'let' ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                'description' => $card['price']['label'].' '.$card['price']['per'],
                'seller' => ['@id' => route('home').'#business'],
            ];
        }

        return $data;
    }
}
