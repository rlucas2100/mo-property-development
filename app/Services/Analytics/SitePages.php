<?php

namespace App\Services\Analytics;

use App\Models\Area;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\Request;
use Throwable;

/** Names for the public pages, so the dashboard says "Junction Flat, Room 1" instead of an address. */
final class SitePages
{
    private const NAMED = [
        'home' => 'Home page',
        'properties.index' => 'All homes',
        'short-stays' => 'Short stays',
        'london' => 'London',
        'surrey' => 'Surrey',
        'enquiries.create' => 'Enquiry form',
        'enquiries.thanks' => 'Enquiry sent',
        'tenants.help' => 'Help for tenants',
        'about' => 'About us',
        'privacy' => 'Privacy',
        'cookies' => 'Cookies',
        'accessibility' => 'Accessibility',
        'credits' => 'Credits',
    ];

    /** @var array<string, array{label: string, kind: string, property_id: ?int, room_id: ?int}>|null */
    private ?array $pages = null;

    public function __construct(private Request $request) {}

    /**
     * Every public page that should be getting visits: listings, rooms and area guides.
     *
     * @return array<string, array{label: string, kind: string, property_id: ?int, room_id: ?int}> keyed by path
     */
    public function all(): array
    {
        if ($this->pages !== null) {
            return $this->pages;
        }

        $pages = [];
        foreach (['home', 'properties.index', 'short-stays', 'london', 'surrey'] as $name) {
            $pages[self::path(route($name, [], false))] = ['label' => self::NAMED[$name], 'kind' => 'page', 'property_id' => null, 'room_id' => null];
        }

        Area::query()->where('is_published', true)->orderBy('sort_order')->get(['id', 'slug', 'name'])
            ->each(function (Area $area) use (&$pages) {
                $pages[self::path(route('areas.show', $area, false))] = ['label' => $area->name.' (area guide)', 'kind' => 'area', 'property_id' => null, 'room_id' => null];
            });

        Property::query()->published()->with('rooms')->orderBy('sort_order')->get()
            ->each(function (Property $home) use (&$pages) {
                $pages[self::path(route('properties.show', $home, false))] = ['label' => $home->name, 'kind' => 'home', 'property_id' => $home->id, 'room_id' => null];
                if ($home->let_type === 'rooms') {
                    foreach ($home->rooms as $room) {
                        $pages[self::path(route('rooms.show', [$home, $room], false))] = ['label' => $home->name.', '.$room->name, 'kind' => 'room', 'property_id' => $home->id, 'room_id' => $room->id];
                    }
                }
            });

        return $this->pages = $pages;
    }

    /** A plain name for any page address that was visited. */
    public function label(string $path): string
    {
        $path = self::path($path);
        if (isset($this->all()[$path])) {
            return $this->all()[$path]['label'];
        }

        try {
            $match = Collector::route($this->request, $path);
        } catch (Throwable) {
            $match = null;
        }
        if (! $match) {
            return $path;
        }
        [$name, $params] = $match;

        return match ($name) {
            'properties.show' => (Property::withTrashed()->where('slug', $params['property'] ?? '')->value('name') ?? 'A home that has been removed'),
            'rooms.show' => (Property::withTrashed()->where('slug', $params['property'] ?? '')->value('name') ?? 'A home').', '.(Room::query()->where('slug', $params['room'] ?? '')->value('name') ?? 'a room'),
            'areas.show' => (Area::query()->where('slug', $params['area'] ?? '')->value('name') ?? 'An area').' (area guide)',
            default => self::NAMED[$name] ?? $path,
        };
    }

    /** "/mohit/homes/x/" and "/mohit/homes/x" are the same page. */
    public static function path(string $path): string
    {
        $path = '/'.ltrim((string) (parse_url($path, PHP_URL_PATH) ?? $path), '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
