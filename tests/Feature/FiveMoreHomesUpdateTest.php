<?php

use App\Models\Area;
use App\Models\Property;
use App\Support\Settings;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;

/*
| The database update that adds the five new London homes, and the guides to
| their three areas, to sites set up before them, such as the live one.
*/

function fiveHomesUpdate(): object
{
    return require database_path('migrations/2026_12_08_100001_five_more_homes_in_london.php');
}

/** A site set up with the first four starter homes, before the new ones were written. */
function siteWithFirstFourHomes(object $update): void
{
    (new ContentSeeder)->add(['junction-flat', 'park-flat', 'hill-house', 'surrey-hills-cottage']);
    Property::query()->where('slug', 'surrey-hills-cottage')->update(['sort_order' => $update::COTTAGE_FIRST_ORDER]);
}

beforeEach(function () {
    $this->seed(RolesSeeder::class);
});

it('adds the five homes and their areas to a site set up before them', function () {
    $update = fiveHomesUpdate();
    siteWithFirstFourHomes($update);
    expect(Property::query()->count())->toBe(4)
        ->and(Area::query()->count())->toBe(2);

    $update->up();

    $homes = Property::query()->with(['area', 'rooms'])->get()->keyBy('slug');
    expect($homes)->toHaveCount(9)
        ->and($homes->whereIn('slug', $update::HOMES)->where('status', 'published'))->toHaveCount(5)
        ->and($homes['lavender-house']->area->slug)->toBe('clapham-junction')
        ->and($homes['lavender-house']->let_type)->toBe('rooms')
        ->and($homes['lavender-house']->rooms->pluck('rent_pcm')->all())->toEqual([100000, 100000])
        ->and($homes['commons-house']->area->slug)->toBe('between-the-commons')
        ->and($homes['riverside-flat']->area->slug)->toBe('london-bridge')
        ->and($homes->whereIn('slug', ['brook-green-flat', 'ravenscourt-flat'])->pluck('area.slug')->unique()->values()->all())->toBe(['hammersmith'])
        ->and($homes['surrey-hills-cottage']->sort_order)->toEqual(20);

    foreach (['between-the-commons', 'hammersmith', 'london-bridge'] as $slug) {
        expect(Area::query()->where('slug', $slug)->firstOrFail()->places()->count())->toBeGreaterThan(10);
    }
});

it('leaves the cottage where it was put in the admin', function () {
    $update = fiveHomesUpdate();
    siteWithFirstFourHomes($update);
    Property::query()->where('slug', 'surrey-hills-cottage')->update(['sort_order' => 1]);

    $update->up();

    expect(Property::query()->where('slug', 'surrey-hills-cottage')->value('sort_order'))->toEqual(1);
});

it('never brings back a home deleted in the admin, and is safe to run twice', function () {
    $update = fiveHomesUpdate();
    siteWithFirstFourHomes($update);
    $update->up();
    $places = Area::query()->withCount('places')->pluck('places_count', 'slug')->all();
    Property::query()->where('slug', 'riverside-flat')->firstOrFail()->delete();

    $update->up();

    expect(Property::query()->where('slug', 'riverside-flat')->exists())->toBeFalse()
        ->and(Property::withTrashed()->count())->toBe(9)
        ->and(Area::query()->withCount('places')->pluck('places_count', 'slug')->all())->toBe($places);
});

it('leaves a site without the starter homes for the setup to fill in', function () {
    fiveHomesUpdate()->up();

    expect(Property::withTrashed()->count())->toBe(0)
        ->and(Area::query()->count())->toBe(0);
});

it('changes the tagline only while it is still the first one', function () {
    $update = fiveHomesUpdate();
    expect(setting('brand_tagline'))->toBe($update::NEW_TAGLINE);   // new sites start with the new one

    Settings::put(['brand_tagline' => $update::OLD_TAGLINE]);
    $update->up();
    expect(setting('brand_tagline'))->toBe($update::NEW_TAGLINE);

    Settings::put(['brand_tagline' => 'Our own words about us.']);
    $update->up();
    expect(setting('brand_tagline'))->toBe('Our own words about us.');
});
