<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Property;
use App\Support\Present;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $homes = Property::query()->published()->with(['area', 'rooms', 'photos'])
            ->orderByDesc('is_featured')->orderBy('sort_order')->get();

        $areas = Area::query()->where('is_published', true)->orderBy('sort_order')->get();

        $rooms = $homes->where('let_type', 'rooms')->flatMap(fn (Property $p) => $p->rooms
            ->where('availability', 'available')
            ->map(fn ($room) => Present::room($room, $p) + ['home' => $p->name, 'homeUrl' => route('properties.show', $p), 'art' => $p->placeholder_art]))
            ->values();

        $description = setting('brand_tagline').' Rooms from about £'.number_format(($homes->where('let_type', 'rooms')->map->rentFrom()->filter()->min() ?? 80000) / 100).' a month plus bills, whole flats and family houses across London, and short stays in Clapham Junction and the Surrey Hills.';

        return Inertia::render('site/Home', [
            'homes' => $homes->map(fn (Property $p) => Present::card($p))->values(),
            'rooms' => $rooms,
            'areas' => $areas->map(fn (Area $a) => Present::area($a) + [
                'homes' => $homes->where('area_id', $a->id)->count(),
            ])->values(),
            'counts' => [
                'homes' => $homes->count(),
                'rooms' => $homes->sum(fn (Property $p) => $p->letsRooms() ? $p->rooms->count() : 0),
                'available' => $rooms->count(),
            ],
        ])->withViewData('seo', Seo::make((string) setting('brand_name'), $description));
    }
}
