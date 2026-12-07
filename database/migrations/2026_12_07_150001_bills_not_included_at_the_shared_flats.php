<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Bills aren't included in the rent at the two shared flats in Clapham
 * Junction, but the site's first wording said they were. Homes added from
 * now on are worded correctly; this corrects homes added before, such as
 * the live site's.
 *
 * Text is only replaced while it is still exactly as first written, so
 * anything already changed in the admin is kept. The made-up sample
 * tenancies and bills are corrected too. Real tenancies keep the terms they
 * were agreed on.
 */
return new class extends Migration
{
    /** For each flat: column => [the first wording, the corrected wording]. */
    public const WORDING = [
        'junction-flat' => [
            'summary' => [
                'A three-bedroom flat in a former council block, let room by room. Shared kitchen, bathroom and living room, with bills and broadband included.',
                'A three-bedroom flat in a former council block, let room by room. Shared kitchen, bathroom and living room.',
            ],
            'description' => [
                "A well-kept three-bedroom flat in a solid, brick-built former council block, a few minutes' walk from Clapham Junction station. Each bedroom is let on its own, so you share the kitchen, bathroom and living room with two other people.\n\nThe rooms come furnished with a bed, wardrobe, desk and chair. Bills are included: gas, electricity, water, council tax and broadband.\n\nThe flat is looked after directly by the family who own it, not an agency. Repairs can be reported online at any time, day or night.",
                "A well-kept three-bedroom flat in a solid, brick-built former council block, a few minutes' walk from Clapham Junction station. Each bedroom is let on its own, so you share the kitchen, bathroom and living room with two other people.\n\nThe rooms come furnished with a bed, wardrobe, desk and chair. Bills are not included in the rent.\n\nThe flat is looked after directly by the family who own it, not an agency. Repairs can be reported online at any time, day or night.",
            ],
            'bills_note' => ['Gas, electricity, water, council tax and broadband', null],
        ],
        'park-flat' => [
            'summary' => [
                'A two-bedroom flat in a former council block, let room by room. Shared kitchen and bathroom, with bills and broadband included.',
                'A two-bedroom flat in a former council block, let room by room. Shared kitchen and bathroom.',
            ],
            'description' => [
                "A tidy two-bedroom flat in a brick-built former council block, between Clapham Junction and Battersea Park. Each double room is let on its own, so you share the kitchen and bathroom with one other person.\n\nBoth rooms come furnished with a double bed, wardrobe and desk. Bills are included: gas, electricity, water, council tax and broadband.\n\nBattersea Park is about 15 minutes' walk away, and Clapham Junction station about 10.",
                "A tidy two-bedroom flat in a brick-built former council block, between Clapham Junction and Battersea Park. Each double room is let on its own, so you share the kitchen and bathroom with one other person.\n\nBoth rooms come furnished with a double bed, wardrobe and desk. Bills are not included in the rent.\n\nBattersea Park is about 15 minutes' walk away, and Clapham Junction station about 10.",
            ],
            'bills_note' => ['Gas, electricity, water, council tax and broadband', null],
        ],
    ];

    /** The feature both flats first listed. */
    public const OLD_FEATURE = 'Bills and broadband included';

    public function up(): void
    {
        $flats = DB::table('properties')->whereIn('slug', array_keys(self::WORDING))->get();

        foreach ($flats as $flat) {
            $changes = ['bills_included' => false, 'updated_at' => now()];

            foreach (self::WORDING[$flat->slug] as $column => [$first, $corrected]) {
                if ($flat->{$column} === $first) {
                    $changes[$column] = $corrected;
                }
            }

            $features = json_decode((string) $flat->features, true);
            if (is_array($features) && in_array(self::OLD_FEATURE, $features, true)) {
                $changes['features'] = json_encode(array_values(array_diff($features, [self::OLD_FEATURE])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            DB::table('properties')->where('id', $flat->id)->update($changes);
            DB::table('rooms')->where('property_id', $flat->id)->update(['bills_included' => false]);

            // Only the made-up examples. A real tenancy keeps what was agreed, and a bill
            // with a receipt attached is left for a person to look at.
            DB::table('tenancies')->where('property_id', $flat->id)->where('is_sample', true)->update(['bills_included' => false]);
            DB::table('expenses')->where('property_id', $flat->id)->where('is_sample', true)->where('category', 'utilities')
                ->whereNotExists(fn (Builder $documents) => $documents->select(DB::raw(1))->from('documents')
                    ->where('documentable_type', 'expense')->whereColumn('documentable_id', 'expenses.id'))
                ->delete();
        }
    }

    public function down(): void
    {
        // Nothing to put back: the first wording was wrong.
    }
};
