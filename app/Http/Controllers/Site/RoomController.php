<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Photo;
use App\Models\Property;
use App\Models\Room;
use App\Support\Geo;
use App\Support\Money;
use App\Support\Present;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function show(Request $request, Property $property, Room $room): Response|RedirectResponse
    {
        abort_unless($property->status === 'published' || $request->user(), 404);

        // Now let as a whole home: old links to its rooms go to the home.
        if (! $property->letsRooms()) {
            return redirect()->route('properties.show', $property, 301);
        }

        $property->load(['area', 'rooms.photos', 'photos']);
        $data = Present::room($room, $property);
        $lat = $property->public_lat ?? $property->area?->lat;
        $lng = $property->public_lng ?? $property->area?->lng;

        // Room photos first; the shared rooms (kitchen, bathroom) from the home's own photos after.
        $photos = $room->photos->concat($property->photos)->map(fn (Photo $ph) => $ph->toImage('(min-width: 1024px) 66vw, 100vw', 1600))->values();

        return Inertia::render('site/RoomDetail', [
            'room' => $data,
            'home' => Present::card($property) + [
                'houseRules' => $property->house_rules ?? [],
                'allFeatures' => $property->features ?? [],
                'billsNote' => $property->bills_note,
            ],
            'photos' => $photos,
            'otherRooms' => $property->rooms->where('id', '!=', $room->id)->map(fn ($r) => Present::room($r, $property))->values(),
            'map' => $lat !== null && $lng !== null ? ['lat' => $lat, 'lng' => $lng, 'label' => $property->location_label ?? $property->name, 'links' => Geo::links($lat, $lng, $property->location_label ?? $property->name)] : null,
        ])->withViewData('seo', Seo::make(
            $room->name.' at '.$property->name,
            Present::room($room, $property)['type'].' to rent at '.$property->name.' for '.Money::format($room->rent_pcm).' a month'.($room->bills_included ? ' including bills' : '').'. '.$room->description,
            [[
                '@context' => 'https://schema.org',
                '@type' => 'Room',
                'name' => $room->name.' at '.$property->name,
                'description' => $room->description,
                'url' => $data['url'],
                'floorSize' => $room->size_sqm ? ['@type' => 'QuantitativeValue', 'value' => $room->size_sqm, 'unitCode' => 'MTK'] : null,
                'containedInPlace' => ['@type' => 'Apartment', 'name' => $property->name, 'url' => route('properties.show', $property)],
            ], Seo::breadcrumbs([
                ['name' => 'Home', 'url' => route('home')],
                ['name' => $property->name, 'url' => route('properties.show', $property)],
                ['name' => $room->name, 'url' => $data['url']],
            ])],
            $data['image']['src'] ?? null,
        ));
    }
}
