<?php

use App\Support\Settings;

/*
| The database update that gives a site set up before the rename, such as the
| live one, the new name.
*/

function nameUpdate(): object
{
    return require database_path('migrations/2026_12_07_170001_the_site_is_now_called_moliving.php');
}

it('swaps the old name wherever the saved settings still use it', function () {
    Settings::put([
        'brand_name' => 'Tyrian Homes',
        'brand_tagline' => 'Tyrian Homes: rooms in Clapham Junction.',
        'contact_name' => 'Mohit',
    ]);

    nameUpdate()->up();

    expect(setting('brand_name'))->toBe('MoLiving')
        ->and(setting('brand_tagline'))->toBe('MoLiving: rooms in Clapham Junction.')
        ->and(setting('contact_name'))->toBe('Mohit');
});

it('keeps a different name chosen in Settings', function () {
    Settings::put(['brand_name' => 'Patel Lettings']);

    nameUpdate()->up();

    expect(setting('brand_name'))->toBe('Patel Lettings');
});

it('uses the new name on a new site', function () {
    expect(Settings::DEFAULTS['brand_name'])->toBe('MoLiving')
        ->and(setting('brand_name'))->toBe('MoLiving');
});
