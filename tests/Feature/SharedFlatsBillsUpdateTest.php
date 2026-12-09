<?php

use App\Models\Document;
use App\Models\Expense;
use App\Models\Property;
use App\Models\Tenancy;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SampleDataSeeder;

/*
| The database update that corrects the shared flats' bills wording on sites
| set up before the change, such as the live one.
*/

function billsUpdate(): object
{
    return require database_path('migrations/2026_12_07_150001_bills_not_included_at_the_shared_flats.php');
}

/** Put a flat back the way the site's first version wrote it (both flats were let room by room then). */
function wordAsFirstWritten(Property $flat, object $update): void
{
    $features = $flat->features;
    array_splice($features, 1, 0, [$update::OLD_FEATURE]);

    $flat->update(collect($update::WORDING[$flat->slug])->map(fn (array $pair) => $pair[0])->all() + [
        'bills_included' => true,
        'features' => $features,
        'let_type' => 'rooms',
        'flexible' => false,
    ]);
    $flat->rooms()->update(['bills_included' => true]);
}

beforeEach(function () {
    $this->seed([RolesSeeder::class, ContentSeeder::class, SampleDataSeeder::class]);
});

it('words homes added before the change exactly like new ones', function () {
    $update = billsUpdate();
    $columns = ['summary', 'description', 'features', 'bills_included', 'bills_note'];
    $flats = Property::query()->whereIn('slug', array_keys($update::WORDING))->get();
    $asNew = $flats->mapWithKeys(fn (Property $flat) => [$flat->slug => $flat->only($columns)]);
    $flats->each(fn (Property $flat) => wordAsFirstWritten($flat, $update));

    $update->up();
    // A site this old also gets the later updates: the homes aren't called a family's any
    // more, and Junction Flat is let as a whole, by the month or for short stays.
    (require database_path('migrations/2026_12_09_100001_worded_as_a_private_business.php'))->up();
    (require database_path('migrations/2026_12_09_200002_clapham_junction_flats_monthly_or_short_stays.php'))->up();

    expect($flats)->toHaveCount(2);
    foreach ($flats as $flat) {
        expect($flat->fresh()->only($columns))->toBe($asNew[$flat->slug])
            ->and($flat->rooms()->where('bills_included', true)->count())->toBe(0);
    }
});

it('keeps wording that was changed in the admin', function () {
    $update = billsUpdate();
    $flat = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    wordAsFirstWritten($flat, $update);
    $flat->update(['summary' => 'Our own words about the flat.', 'bills_note' => 'Housemates share the bills.']);

    $update->up();

    expect($flat->fresh())
        ->summary->toBe('Our own words about the flat.')
        ->bills_note->toBe('Housemates share the bills.')
        ->description->toBe($update::WORDING['junction-flat']['description'][1])
        ->bills_included->toBeFalse();
});

it('corrects the made-up tenancies and bills, and leaves real ones alone', function () {
    $flat = Property::query()->where('slug', 'park-flat')->firstOrFail();
    [$madeUp, $real] = Tenancy::query()->where('property_id', $flat->id)->where('is_sample', true)->take(2)->get()->all();
    $madeUp->update(['bills_included' => true]);
    $real->update(['bills_included' => true, 'is_sample' => false]);

    $bill = ['property_id' => $flat->id, 'category' => 'utilities', 'description' => 'Gas and electricity', 'supplier' => 'Sample Energy', 'amount' => 16500, 'paid_on' => today()];
    $madeUpBill = Expense::query()->create($bill + ['is_sample' => true]);
    $billWithReceipt = Expense::query()->create($bill + ['is_sample' => true]);
    Document::query()->create(['documentable_type' => 'expense', 'documentable_id' => $billWithReceipt->id, 'title' => 'Receipt', 'path' => 'documents/receipt.pdf', 'original_name' => 'receipt.pdf', 'mime' => 'application/pdf', 'size' => 1000]);
    $realBill = Expense::query()->create($bill + ['is_sample' => false]);
    $councilTax = Expense::query()->where('property_id', $flat->id)->where('category', 'council_tax')->firstOrFail();

    billsUpdate()->up();

    expect($madeUp->fresh()->bills_included)->toBeFalse()
        ->and($real->fresh()->bills_included)->toBeTrue()
        ->and($madeUpBill->fresh())->toBeNull()
        ->and($billWithReceipt->fresh())->not->toBeNull()
        ->and($realBill->fresh())->not->toBeNull()
        ->and($councilTax->fresh())->not->toBeNull();
});
