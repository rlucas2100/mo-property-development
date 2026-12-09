<?php

use App\Models\Area;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;

/*
| The database update that offers the two flats near Clapham Junction by the
| month or for short stays, on sites set up before the change, such as the
| live one: Junction Flat stops being let room by room, and Battersea Flat is
| added second in the list.
*/

function flexibleFlatsUpdate(): object
{
    return require database_path('migrations/2026_12_09_200002_clapham_junction_flats_monthly_or_short_stays.php');
}

/** Put the site back the way it was set up before: Junction Flat let room by room, and no Battersea Flat. */
function siteBeforeFlexibleFlats(object $update): Property
{
    Property::withTrashed()->where('slug', 'battersea-flat')->forceDelete();
    Property::query()->where('sort_order', '>', 2)->where('sort_order', '<', 20)->decrement('sort_order');

    $flat = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    $freeFrom = today()->addMonth()->startOfMonth()->addDays(8)->toDateString();
    $flat->update($update::ROOMS_WORDING + [
        'let_type' => 'rooms', 'flexible' => false,
        'rent_pcm' => null, 'nightly_from' => null, 'min_nights' => null, 'max_guests' => null,
        'available_from' => $freeFrom,
        'private_notes' => $update::STARTER_NOTE,
    ]);
    foreach ([1 => 95000, 2 => 90000, 3 => 85000] as $n => $rent) {
        $flat->rooms()->create(['slug' => 'room-'.$n, 'name' => 'Room '.$n, 'rent_pcm' => $rent, 'sort_order' => $n, 'available_from' => $n === 1 ? $freeFrom : null]);
    }

    return $flat->fresh();
}

beforeEach(function () {
    $this->seed([RolesSeeder::class, ContentSeeder::class]);
});

it('words Junction Flat exactly like a new site, and adds Battersea Flat second in the list', function () {
    $update = flexibleFlatsUpdate();
    $columns = ['let_type', 'flexible', 'headline', 'summary', 'description', 'features', 'house_rules',
        'rent_pcm', 'nightly_from', 'min_nights', 'max_guests', 'available_from', 'private_notes'];
    $asNew = Property::query()->where('slug', 'junction-flat')->firstOrFail()->only($columns);
    $order = Property::query()->orderBy('sort_order')->pluck('slug')->all();

    $flat = siteBeforeFlexibleFlats($update);
    expect(Property::query()->where('slug', 'battersea-flat')->exists())->toBeFalse()
        ->and($flat->letsRooms())->toBeTrue();

    $update->up();

    expect($flat->fresh()->only($columns))->toEqual($asNew)
        ->and($flat->rooms()->count())->toBe(3)   // kept, with their history, out of sight
        ->and(Property::query()->orderBy('sort_order')->pluck('slug')->all())->toBe($order);

    $battersea = Property::query()->where('slug', 'battersea-flat')->sole();
    expect($battersea->isFlexible())->toBeTrue()
        ->and($battersea->status)->toBe('published')
        ->and($battersea->area->slug)->toBe('clapham-junction');
});

it('keeps words and prices changed in the admin', function () {
    $update = flexibleFlatsUpdate();
    $flat = siteBeforeFlexibleFlats($update);
    $flat->update([
        'headline' => 'Our own headline',
        'features' => ['Our own list'],
        'rent_pcm' => 310000,
        'private_notes' => 'Our own notes',
        'available_from' => today()->addWeeks(2)->toDateString(),
    ]);

    $update->up();

    $flat = $flat->fresh();
    $new = (new ContentSeeder)->starter('junction-flat');
    expect($flat->isFlexible())->toBeTrue()
        ->and($flat->headline)->toBe('Our own headline')
        ->and($flat->features)->toBe(['Our own list'])
        ->and($flat->rent_pcm)->toEqual(310000)
        ->and($flat->private_notes)->toBe('Our own notes')
        ->and($flat->available_from?->toDateString())->toBe(today()->addWeeks(2)->toDateString())
        // Words still as first written are changed.
        ->and($flat->summary)->toBe($new['summary'])
        ->and($flat->house_rules)->toBe($new['house_rules'])
        ->and($flat->nightly_from)->toEqual($new['nightly_from']);
});

it('leaves Junction Flat let room by room while real tenants live in its rooms', function () {
    $update = flexibleFlatsUpdate();
    $flat = siteBeforeFlexibleFlats($update);
    $tenant = Tenant::query()->create(['first_name' => 'Sam', 'last_name' => 'Taylor', 'email' => 'sam@example.com']);
    Tenancy::query()->create([
        'tenant_id' => $tenant->id, 'property_id' => $flat->id, 'room_id' => $flat->rooms()->value('id'),
        'starts_on' => today()->subMonths(3)->toDateString(), 'status' => 'active', 'rent_amount' => 95000, 'rent_due_day' => 1,
    ]);

    $update->up();

    expect($flat->fresh()->letsRooms())->toBeTrue()
        ->and($flat->fresh()->headline)->toBe($update::ROOMS_WORDING['headline'])
        // Battersea Flat is new, so it's added all the same.
        ->and(Property::query()->where('slug', 'battersea-flat')->exists())->toBeTrue();
});

it('changes a flat whose rooms only had made-up tenants', function () {
    $update = flexibleFlatsUpdate();
    $flat = siteBeforeFlexibleFlats($update);
    $tenant = Tenant::query()->create(['first_name' => 'Sam', 'last_name' => 'Taylor', 'email' => 'sam@example.com', 'is_sample' => true]);
    Tenancy::query()->create([
        'tenant_id' => $tenant->id, 'property_id' => $flat->id, 'room_id' => $flat->rooms()->value('id'), 'is_sample' => true,
        'starts_on' => today()->subMonths(3)->toDateString(), 'status' => 'active', 'rent_amount' => 95000, 'rent_due_day' => 1,
    ]);

    $update->up();

    expect($flat->fresh()->isFlexible())->toBeTrue();
});

it('never brings back a flat deleted in the admin, and is safe to run twice', function () {
    $update = flexibleFlatsUpdate();
    siteBeforeFlexibleFlats($update);

    $update->up();
    Property::query()->where('slug', 'battersea-flat')->sole()->delete();
    $order = Property::query()->orderBy('sort_order')->pluck('sort_order', 'slug')->all();

    $update->up();

    expect(Property::withTrashed()->where('slug', 'battersea-flat')->count())->toBe(1)
        ->and(Property::query()->where('slug', 'battersea-flat')->exists())->toBeFalse()
        ->and(Property::query()->orderBy('sort_order')->pluck('sort_order', 'slug')->all())->toBe($order);
});

it('leaves a site without the starter homes for the setup to fill in', function () {
    Property::withTrashed()->forceDelete();
    Area::query()->delete();

    flexibleFlatsUpdate()->up();

    expect(Property::withTrashed()->count())->toBe(0)
        ->and(Area::query()->count())->toBe(0);
});
