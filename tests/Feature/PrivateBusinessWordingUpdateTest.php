<?php

use App\Models\Property;
use App\Support\Settings;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;

/*
| The database update that stops describing the homes as a family business, on
| sites set up before the change, such as the live one.
*/

function privateWordingUpdate(): object
{
    return require database_path('migrations/2026_12_09_100001_worded_as_a_private_business.php');
}

beforeEach(function () {
    $this->seed([RolesSeeder::class, ContentSeeder::class]);
});

it('words homes added before the change exactly like new ones', function () {
    $update = privateWordingUpdate();
    $asNew = Property::query()->pluck('description', 'slug')->all();
    Property::query()->get()->each(fn (Property $home) => $home->update([
        'description' => strtr($home->description, array_flip($update::SENTENCES)),
    ]));
    expect(Property::query()->where('description', 'like', '%family who own%')->count())->toBe(2);

    $update->up();
    $update->up();   // safe to run twice

    expect(Property::query()->pluck('description', 'slug')->all())->toBe($asNew)
        ->and(Property::query()->where('description', 'like', '%family who own%')->exists())->toBeFalse();
});

it('keeps the rest of a description changed in the admin', function () {
    $update = privateWordingUpdate();
    $flat = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    $house = Property::query()->where('slug', 'lavender-house')->firstOrFail();
    $flat->update(['description' => "Our own words about the flat.\n\nThe flat is looked after directly by the family who own it, not an agency."]);
    $house->update(['description' => 'Our own words about the house.']);

    $update->up();

    expect($flat->fresh()->description)->toBe("Our own words about the flat.\n\nThe flat is privately owned and managed directly, not through an agency.")
        ->and($house->fresh()->description)->toBe('Our own words about the house.');
});

it('changes the tagline only while it is still one the site started with', function () {
    $update = privateWordingUpdate();
    expect(setting('brand_tagline'))->toBe($update::NEW_TAGLINE);   // new sites start with the new one

    foreach ($update::OLD_TAGLINES as $old) {
        Settings::put(['brand_tagline' => $old]);
        $update->up();
        expect(setting('brand_tagline'))->toBe($update::NEW_TAGLINE);
    }

    Settings::put(['brand_tagline' => 'Our own words about us.']);
    $update->up();
    expect(setting('brand_tagline'))->toBe('Our own words about us.');
});

it('describes the business as privately owned in what search engines see', function () {
    $this->withoutVite();

    foreach ([route('home'), route('about'), route('properties.index')] as $url) {
        $this->get($url)->assertOk()
            ->assertDontSee('family business')
            ->assertDontSee('family who');
    }

    $this->get(route('about'))->assertSee('A privately owned lettings business');
});
