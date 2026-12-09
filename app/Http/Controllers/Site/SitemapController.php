<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Property;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            [route('home'), null, '1.0'],
            [route('properties.index'), null, '0.9'],
            [route('short-stays'), null, '0.8'],
            [route('london'), null, '0.8'],
            [route('surrey'), null, '0.8'],
            [route('enquiries.create'), null, '0.6'],
            [route('tenants.help'), null, '0.5'],
            [route('about'), null, '0.4'],
            ...(setting('agency_enabled') ? [[route('landlords'), null, '0.5']] : []),
            [route('accessibility'), null, '0.3'],
            [route('privacy'), null, '0.2'],
        ];

        foreach (Area::query()->where('is_published', true)->get() as $area) {
            $urls[] = [route('areas.show', $area), $area->updated_at, '0.7'];
        }

        foreach (Property::query()->published()->with('rooms')->get() as $home) {
            $urls[] = [route('properties.show', $home), $home->updated_at, '0.9'];
            foreach ($home->letsRooms() ? $home->rooms : [] as $room) {
                $urls[] = [route('rooms.show', [$home, $room]), $room->updated_at, '0.7'];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$loc, $updated, $priority]) {
            $xml .= '  <url><loc>'.e($loc).'</loc>'.($updated ? '<lastmod>'.$updated->toDateString().'</lastmod>' : '').'<priority>'.$priority.'</priority></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
