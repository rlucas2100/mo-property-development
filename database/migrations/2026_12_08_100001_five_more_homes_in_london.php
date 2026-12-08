<?php

use App\Services\Analytics\Dashboard;
use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
| Five more London homes: a house with two rooms off Lavender Hill, a family
| house between Wandsworth Common and Clapham Common, a flat on the river at
| London Bridge, and two flats in Hammersmith, with guides to their three new
| areas. A site set up before they were written, such as the live one, gets
| them here; a new site gets them with the rest of the starter homes at
| /setup. A home deleted in the admin isn't brought back, and a site that
| didn't take the starter homes is left without them.
*/
return new class extends Migration
{
    public const HOMES = ['lavender-house', 'commons-house', 'riverside-flat', 'brook-green-flat', 'ravenscourt-flat'];

    /** The cottage's first place in the list, before the new homes came. */
    public const COTTAGE_FIRST_ORDER = 4;

    public const OLD_TAGLINE = 'Rooms and homes in Clapham Junction and Surrey, looked after by a family who live nearby.';

    public const NEW_TAGLINE = 'Rooms and homes in London and Surrey, looked after by a family who live nearby.';

    public function up(): void
    {
        // The tagline, while it is still exactly as first written.
        $tagline = DB::table('settings')->where('key', 'brand_tagline')->value('value');
        if ($tagline !== null && json_decode((string) $tagline, true) === self::OLD_TAGLINE) {
            DB::table('settings')->where('key', 'brand_tagline')->update(['value' => json_encode(self::NEW_TAGLINE), 'updated_at' => now()]);
        }
        Cache::forget('site-settings');

        // The starter homes come with their area guides, so no guides means no starter homes.
        if (! DB::table('areas')->exists()) {
            return;
        }

        (new ContentSeeder)->add(self::HOMES);

        // The Surrey cottage moves after the London homes, unless its place was changed in the admin.
        DB::table('properties')->where('slug', 'surrey-hills-cottage')->where('sort_order', self::COTTAGE_FIRST_ORDER)
            ->update(['sort_order' => 20, 'updated_at' => now()]);

        Dashboard::flush(true);
    }

    public function down(): void
    {
        // Nothing to take away: by now the homes may have tenants, photos and history.
    }
};
