<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Property;
use App\Support\Present;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AreaController extends Controller
{
    public const REGIONS = [
        'london' => [
            'name' => 'London',
            'heading' => 'Homes in London',
            'tagline' => 'From Clapham Junction and the commons to Hammersmith and the river at London Bridge.',
            'intro' => "Most of our London homes are in and around Clapham Junction, in Battersea, south-west London: shared flats and houses near the station, two flats you can rent by the month or book for a short stay, and family houses up the hill towards Wandsworth Common and Clapham Common. Victoria and Waterloo are under 10 minutes away by train, and Buckingham Palace is about three miles up the road.\n\nWe also have two flats in Hammersmith, in west London, near the river and the Piccadilly line to Heathrow, and a flat on the Thames at London Bridge, with views along the river to Tower Bridge.",
            'hero' => 'battersea',
        ],
        'surrey' => [
            'name' => 'Surrey',
            'heading' => 'Homes in Surrey',
            'tagline' => 'Rolling hills, woods and vineyards, under an hour from London.',
            'intro' => "Surrey is London's green neighbour: rolling hills, ancient woodland, vineyards and village pubs, under an hour from the city by train. Our Surrey home is a cottage near Dorking, in the Surrey Hills, made for weekends away and long walks.",
            'hero' => 'leafy',
        ],
    ];

    public function region(Request $request, string $region): Response
    {
        $meta = self::REGIONS[$region];
        $areas = Area::query()->where('region', $region)->where('is_published', true)->with('places')->orderBy('sort_order')->get();
        $homes = Property::query()->published()->whereIn('area_id', $areas->pluck('id'))->with(['area', 'rooms', 'photos'])->orderBy('sort_order')->get();

        return Inertia::render('site/Region', [
            'region' => ['key' => $region] + $meta,
            'areas' => $areas->map(fn (Area $a) => Present::area($a) + [
                'highlights' => collect(Present::places($a->places->where('is_highlight', true), $a->lat, $a->lng))->take(6)->values(),
            ])->values(),
            'homes' => $homes->map(fn (Property $p) => Present::card($p))->values(),
            'places' => $areas->flatMap(fn (Area $a) => Present::places($a->places->where('is_highlight', true)))->values(),
            'otherRegion' => ['key' => $region === 'london' ? 'surrey' : 'london', 'name' => $region === 'london' ? 'Surrey' : 'London', 'url' => route($region === 'london' ? 'surrey' : 'london')],
        ])->withViewData('seo', Seo::make($meta['heading'], $meta['intro']));
    }

    public function show(Request $request, Area $area): Response
    {
        abort_unless($area->is_published || $request->user(), 404);

        $area->load('places');
        $homes = Property::query()->published()->where('area_id', $area->id)->with(['area', 'rooms', 'photos'])->orderBy('sort_order')->get();

        return Inertia::render('site/Area', [
            'area' => Present::area($area) + [
                'sections' => $area->sections ?? [],
                'facts' => $area->facts ?? [],
                'transport' => $area->transport ?? [],
                'regionName' => self::REGIONS[$area->region]['name'] ?? ucfirst($area->region),
                'regionUrl' => isset(self::REGIONS[$area->region]) ? route($area->region) : null,
            ],
            'places' => Present::places($area->places, $area->lat, $area->lng),
            'homes' => $homes->map(fn (Property $p) => Present::card($p))->values(),
        ])->withViewData('seo', Seo::make(
            'Living in '.$area->name,
            $area->intro ?? (string) $area->tagline,
            [[
                '@context' => 'https://schema.org',
                '@type' => 'Place',
                'name' => $area->name,
                'description' => $area->tagline,
                'geo' => $area->lat !== null ? ['@type' => 'GeoCoordinates', 'latitude' => $area->lat, 'longitude' => $area->lng] : null,
            ]],
        ));
    }
}
