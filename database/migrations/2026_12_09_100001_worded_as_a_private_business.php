<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
| The site now describes the homes as privately owned and managed, instead of
| as a family business. A site set up before the change, such as the live one,
| saved the old words in two places: the tagline in Admin > Settings, and a
| closing sentence in some home descriptions. Each is changed only while it is
| still exactly as first written, so anything reworded in the admin is kept.
*/
return new class extends Migration
{
    /** The taglines the site has started with that mention the family. */
    public const OLD_TAGLINES = [
        'Rooms and homes in Clapham Junction and Surrey, looked after by a family who live nearby.',
        'Rooms and homes in London and Surrey, looked after by a family who live nearby.',
    ];

    public const NEW_TAGLINE = 'Rooms and homes in London and Surrey, privately owned and managed.';

    /** The starter homes' closing sentence: first wording => new wording. */
    public const SENTENCES = [
        'The flat is looked after directly by the family who own it, not an agency.' => 'The flat is privately owned and managed directly, not through an agency.',
        'The house is looked after directly by the family who own it, not an agency.' => 'The house is privately owned and managed directly, not through an agency.',
    ];

    public function up(): void
    {
        $tagline = DB::table('settings')->where('key', 'brand_tagline')->value('value');
        if ($tagline !== null && in_array(json_decode((string) $tagline, true), self::OLD_TAGLINES, true)) {
            DB::table('settings')->where('key', 'brand_tagline')->update(['value' => json_encode(self::NEW_TAGLINE), 'updated_at' => now()]);
        }
        Cache::forget('site-settings');

        foreach (DB::table('properties')->get(['id', 'description']) as $home) {
            $description = strtr((string) $home->description, self::SENTENCES);

            if ($home->description !== null && $description !== $home->description) {
                DB::table('properties')->where('id', $home->id)->update(['description' => $description, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Nothing to put back: the homes are no longer described as a family's.
    }
};
