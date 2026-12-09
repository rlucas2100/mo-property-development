<?php

use App\Services\Analytics\Dashboard;
use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Two flats near Clapham Junction can now be rented by the month or booked for
| short stays. Junction Flat, the three-bedroom flat in the former council
| block, stops being let room by room and is offered as a whole; its rooms
| are kept, with their history, out of sight. Battersea Flat, a one-bedroom
| flat, is added second in the list. A site set up before this, such as the
| live one, gets the changes here; a new site gets the flats this way at
| /setup. Words changed in the admin are kept, and a flat with real tenants
| still in its rooms is left to be changed in the admin once they've moved out.
*/
return new class extends Migration
{
    /** Junction Flat's words as first written, while it was let room by room. */
    public const ROOMS_WORDING = [
        'headline' => 'Three double rooms in a bright flat, a few minutes from Clapham Junction station',
        'summary' => 'A three-bedroom flat in a former council block, let room by room. Shared kitchen, bathroom and living room.',
        'description' => "A well-kept three-bedroom flat in a solid, brick-built former council block, a few minutes' walk from Clapham Junction station. Each bedroom is let on its own, so you share the kitchen, bathroom and living room with two other people.\n\nThe rooms come furnished with a bed, wardrobe, desk and chair. Bills are not included in the rent.\n\nThe flat is privately owned and managed directly, not through an agency. Repairs can be reported online at any time, day or night.",
        'features' => ['Fully furnished rooms', 'Gas central heating', 'Washing machine', 'Balcony', 'Five minutes to the station'],
        'house_rules' => ['No smoking inside', 'Quiet after 11pm on weeknights', 'Let housemates know if a guest is staying over', 'Keep the kitchen and bathroom tidy (a rota helps)'],
    ];

    /** The private note every starter home came with. */
    public const STARTER_NOTE = "Starter details, written before Mohit's own photos and facts arrived. Check the description, rooms, prices and map point, then add photos.";

    public function up(): void
    {
        $this->junctionFlat();

        // The starter homes come with their area guides, so no guides means no starter homes.
        // A flat deleted in the admin isn't brought back.
        if (DB::table('areas')->exists() && ! DB::table('properties')->where('slug', 'battersea-flat')->exists()) {
            (new ContentSeeder)->add(['battersea-flat']);

            // Second in the list, after Junction Flat: the homes from second place on move down one.
            $added = DB::table('properties')->where('slug', 'battersea-flat')->value('id');
            if ($added) {
                DB::table('properties')->where('id', '!=', $added)->where('sort_order', '>=', 2)->increment('sort_order');
            }
        }

        Dashboard::flush(true);
    }

    public function down(): void
    {
        // Nothing to undo: by now the flats may have bookings, tenants and history.
    }

    private function junctionFlat(): void
    {
        $flat = DB::table('properties')->where('slug', 'junction-flat')->whereNull('deleted_at')->first();
        if (! $flat || $flat->let_type !== 'rooms') {
            return;   // deleted, or already let another way in the admin
        }

        $tenantsInRooms = DB::table('tenancies')->where('property_id', $flat->id)->whereNotNull('room_id')
            ->where('is_sample', false)->whereIn('status', ['upcoming', 'active', 'ending'])->exists();
        if ($tenantsInRooms) {
            return;
        }

        $starter = (new ContentSeeder)->starter('junction-flat');
        $changes = ['let_type' => 'whole', 'flexible' => true, 'updated_at' => now()];

        foreach (['rent_pcm', 'nightly_from', 'min_nights', 'max_guests'] as $field) {
            if ($flat->{$field} === null) {
                $changes[$field] = $starter[$field];
            }
        }

        // The flat's "free from" date was Room 1's. As a whole, it's free now.
        $roomOneFrom = DB::table('rooms')->where('property_id', $flat->id)->where('slug', 'room-1')->value('available_from');
        if ($flat->available_from !== null && $flat->available_from === $roomOneFrom) {
            $changes['available_from'] = null;
        }

        foreach (['headline', 'summary', 'description'] as $field) {
            if ($flat->{$field} === self::ROOMS_WORDING[$field]) {
                $changes[$field] = $starter[$field];
            }
        }
        foreach (['features', 'house_rules'] as $field) {
            if (json_decode((string) $flat->{$field}, true) === self::ROOMS_WORDING[$field]) {
                $changes[$field] = json_encode($starter[$field]);
            }
        }
        if ($flat->private_notes === self::STARTER_NOTE) {
            $changes['private_notes'] = $starter['private_notes'];
        }

        DB::table('properties')->where('id', $flat->id)->update($changes);
    }
};
