<?php

use App\Models\Enquiry;
use App\Models\Property;
use App\Models\User;
use App\Services\ShortLetLimit;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Crypt;

/*
| Homes rented by the month or booked for short stays, like the two flats near
| Clapham Junction: how the website shows them, how guests ask for dates, the
| 90-night count, and choosing it for a home in the admin.
*/

beforeEach(function () {
    $this->withoutVite();
    $this->seed([RolesSeeder::class, ContentSeeder::class]);
    $this->flat = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    $this->owner = User::factory()->create();
    $this->owner->assignRole('owner');
});

/** The slugs of the homes a listing page shows. */
function listedSlugs(string $url): array
{
    $page = json_decode((string) json_encode(test()->get($url)->assertOk()->viewData('page')), true);

    return collect($page['props']['homes'])->pluck('slug')->all();
}

it('offers both Clapham Junction flats by the month and for short stays', function () {
    $flats = Property::query()->whereIn('slug', ['junction-flat', 'battersea-flat'])->get();
    expect($flats)->toHaveCount(2);

    foreach ($flats as $flat) {
        expect($flat->isFlexible())->toBeTrue()
            ->and($flat->letsRooms())->toBeFalse()
            ->and($flat->openForShortStays())->toBeTrue()
            ->and($flat->letTypeLabel())->toBe('Monthly or short stays')
            ->and($flat->rent_pcm)->toBeGreaterThan(0)
            ->and($flat->nightly_from)->toBeGreaterThan(0);
    }

    // They show with the short stays, beside the cottage, and with the homes to rent by the month.
    expect(listedSlugs(route('short-stays')))->toContain('junction-flat', 'battersea-flat', 'surrey-hills-cottage')
        ->and(listedSlugs(route('properties.index', ['type' => 'short_stay'])))->toContain('junction-flat', 'battersea-flat', 'surrey-hills-cottage')
        ->and(listedSlugs(route('properties.index', ['type' => 'whole'])))->toContain('junction-flat', 'battersea-flat')
        ->and(listedSlugs(route('properties.index', ['type' => 'rooms'])))->not->toContain('junction-flat', 'battersea-flat');
});

it('shows a flexible flat with both prices, and without its old rooms', function () {
    // A room kept from when the flat was let room by room.
    $room = $this->flat->rooms()->create(['slug' => 'room-1', 'name' => 'Room 1', 'rent_pcm' => 95000]);

    $this->get(route('properties.show', $this->flat))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('site/HomeDetail', false)
            ->where('home.flexible', true)
            ->where('home.shortStays', true)
            ->where('home.letTypeLabel', 'Monthly or short stays')
            ->where('home.price.amount', 290000)
            ->where('home.nightly.amount', 22000)
            ->where('rooms', []));

    // The old room's address goes to the flat, so links to it still work.
    $this->get(route('rooms.show', [$this->flat, $room]))
        ->assertStatus(301)
        ->assertRedirect(route('properties.show', $this->flat));
});

it('stops offering short stays while the flat is let by the month', function () {
    $this->flat->update(['availability' => 'let']);

    expect($this->flat->fresh()->openForShortStays())->toBeFalse()
        ->and($this->flat->fresh()->takesShortStays())->toBeTrue();   // still counted for the 90 nights

    $page = json_decode((string) json_encode($this->get(route('enquiries.create', ['type' => 'short_stay']))->assertOk()->viewData('page')), true);
    $homes = collect($page['props']['homes'])->keyBy('name');
    expect($homes['Junction Flat']['shortStays'])->toBeFalse()
        ->and($homes['Battersea Flat']['shortStays'])->toBeTrue()
        ->and($homes['Junction Flat']['rooms'])->toBe([]);
});

it('takes a short stay request for a flat', function () {
    $this->post(route('enquiries.store'), [
        'type' => 'short_stay', 'property_id' => $this->flat->id,
        'check_in' => today()->addWeeks(3)->toDateString(), 'check_out' => today()->addWeeks(3)->addDays(4)->toDateString(), 'guests' => 4,
        'name' => 'Sam Taylor', 'email' => 'sam@example.com',
        'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $enquiry = Enquiry::query()->sole();
    expect($enquiry->type)->toBe('short_stay')
        ->and((int) $enquiry->property_id)->toBe($this->flat->id)
        ->and((int) $enquiry->guests)->toBe(4);
});

it('counts the 90 nights a year for the London flats only', function () {
    $limits = app(ShortLetLimit::class);
    $home = fn (string $slug) => Property::query()->where('slug', $slug)->firstOrFail();

    expect($limits->status($home('junction-flat'))['applies'])->toBeTrue()
        ->and($limits->status($home('battersea-flat'))['applies'])->toBeTrue()
        ->and($limits->status($home('park-flat'))['applies'])->toBeFalse()              // let room by room
        ->and($limits->status($home('surrey-hills-cottage'))['applies'])->toBeFalse();  // not in London

    // Rented only by the month, it takes no short stays to count.
    $this->flat->update(['flexible' => false]);
    expect($limits->status($this->flat->fresh())['applies'])->toBeFalse();
});

it('lets the owner choose monthly or short stays for a home, and go back to rooms', function () {
    $park = Property::query()->where('slug', 'park-flat')->firstOrFail();
    $rooms = $park->rooms()->count();
    expect($rooms)->toBeGreaterThan(0);

    $this->actingAs($this->owner)
        ->patch(route('admin.properties.update', $park), ['let_type' => 'flexible', 'nightly_from' => '150', 'min_nights' => 2, 'max_guests' => 4])
        ->assertSessionHasNoErrors();
    expect($park->fresh())
        ->let_type->toBe('whole')
        ->flexible->toBeTrue()
        ->nightly_from->toEqual(15000);

    // The form shows the choice it was given, the 90-night count, and the rooms kept out of sight.
    $this->get(route('admin.properties.edit', $park->fresh()))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('home.let_type', 'whole')
            ->where('home.flexible', true)
            ->where('home.hiddenRooms', $rooms)
            ->where('home.shortLets.applies', true));

    $this->patch(route('admin.properties.update', $park->fresh()), ['let_type' => 'whole'])->assertSessionHasNoErrors();
    expect($park->fresh())->let_type->toBe('whole')->flexible->toBeFalse();

    $this->patch(route('admin.properties.update', $park->fresh()), ['let_type' => 'rooms'])->assertSessionHasNoErrors();
    expect($park->fresh())->let_type->toBe('rooms')->flexible->toBeFalse()
        ->and($park->fresh()->rooms()->count())->toBe($rooms);

    // "Flexible" is a choice in the form, never a way of letting stored on its own.
    $this->patch(route('admin.properties.update', $park->fresh()), ['let_type' => 'sometimes'])->assertSessionHasErrors('let_type');
});
