<?php

use App\Models\Activity;
use App\Models\ConversionEvent;
use App\Models\Enquiry;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Viewing;
use App\Services\Automation;
use App\Services\EnquiryRetention;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Http;

/*
| The privacy page promises: "Enquiries that don't lead to a tenancy or
| booking are deleted within 12 months." The daily clean-up keeps that
| promise without losing the lettings statistics.
*/

beforeEach(function () {
    $this->seed([RolesSeeder::class, ContentSeeder::class]);
    $this->home = Property::query()->where('slug', 'junction-flat')->firstOrFail();
});

/** An enquiry that arrived this many months ago. */
function enquiryFrom(Property $home, string $name, int $monthsAgo): Enquiry
{
    $when = now()->subMonthsNoOverflow($monthsAgo);

    return Enquiry::query()->create([
        'type' => 'rent', 'property_id' => $home->id, 'name' => $name,
        'email' => str($name)->slug().'@example.com', 'phone' => '07700 900123',
        'message' => 'Is the room still free?', 'status' => 'closed',
        'created_at' => $when, 'updated_at' => $when,
    ]);
}

it('deletes enquiries 12 months after they arrive, with the activity lines that name the person', function () {
    $old = enquiryFrom($this->home, 'Olivia Old', 13);
    $recent = enquiryFrom($this->home, 'Rachel Recent', 11);
    Activity::log('enquiry_received', 'New enquiry from Olivia Old about Junction flat', $old);
    Activity::log('enquiry_received', 'New enquiry from Rachel Recent about Junction flat', $recent);
    expect(ConversionEvent::query()->where('stage', 'enquiry')->count())->toBe(2);

    $result = app(EnquiryRetention::class)->run();

    expect($result)->toBe(['enquiries' => 1, 'viewings' => 0, 'activity' => 1])
        ->and(Enquiry::query()->pluck('name')->all())->toBe(['Rachel Recent'])
        ->and(Activity::query()->where('description', 'like', '%Olivia%')->exists())->toBeFalse()
        ->and(Activity::query()->where('description', 'like', '%Rachel%')->exists())->toBeTrue()
        // The lettings statistics keep their numbers. They never held names.
        ->and(ConversionEvent::query()->where('stage', 'enquiry')->count())->toBe(2)
        ->and(ConversionEvent::query()->where('enquiry_id', $old->id)->exists())->toBeFalse();
});

it('keeps an enquiry that became a tenancy, and its viewing', function () {
    $sam = enquiryFrom($this->home, 'Sam Taylor', 14);
    $viewing = Viewing::query()->create([
        'enquiry_id' => $sam->id, 'property_id' => $this->home->id, 'name' => 'Sam Taylor', 'phone' => '07700 900123',
        'starts_at' => now()->subMonthsNoOverflow(14)->addDays(3)->setTime(18, 0), 'status' => 'done',
    ]);
    $tenant = Tenant::query()->create(['first_name' => 'Sam', 'last_name' => 'Taylor', 'email' => 'sam-taylor@example.com']);
    Tenancy::query()->create([
        'tenant_id' => $tenant->id, 'property_id' => $this->home->id, 'enquiry_id' => $sam->id,
        'starts_on' => now()->subMonthsNoOverflow(13)->toDateString(), 'rent_amount' => 85000,
    ]);

    expect(app(EnquiryRetention::class)->run())->toBe(['enquiries' => 0, 'viewings' => 0, 'activity' => 0])
        ->and(Enquiry::query()->whereKey($sam->id)->exists())->toBeTrue()
        ->and($viewing->fresh()->name)->toBe('Sam Taylor')
        ->and($viewing->fresh()->phone)->toBe('07700 900123');
});

it('takes the names off viewings over 12 months old but keeps the date and home', function () {
    $then = now()->subMonthsNoOverflow(13)->setTime(18, 30);
    $old = Viewing::query()->create([
        'property_id' => $this->home->id, 'name' => 'Victor Viewer', 'phone' => '07700 900555',
        'email' => 'victor@example.com', 'notes' => 'Works nights', 'starts_at' => $then, 'status' => 'done',
    ]);
    $recent = Viewing::query()->create([
        'property_id' => $this->home->id, 'name' => 'Nina Newer', 'phone' => '07700 900666',
        'starts_at' => now()->subMonthsNoOverflow(2), 'status' => 'done',
    ]);
    // "Viewing booked with ..." lines belong to the home, so they go by date.
    Activity::query()->create([
        'action' => 'viewing_booked', 'description' => 'Viewing booked with Victor Viewer',
        'subject_type' => $this->home->getMorphClass(), 'subject_id' => $this->home->id, 'created_at' => $then->subWeek(),
    ]);
    Activity::log('viewing_booked', 'Viewing booked with Nina Newer', $this->home);

    $result = app(EnquiryRetention::class)->run();

    $old->refresh();
    expect($result)->toBe(['enquiries' => 0, 'viewings' => 1, 'activity' => 1])
        ->and($old->name)->toBe(EnquiryRetention::REMOVED)
        ->and([$old->phone, $old->email, $old->notes])->toBe([null, null, null])
        ->and($old->starts_at->equalTo($then))->toBeTrue()
        ->and((int) $old->property_id)->toBe($this->home->id)
        ->and($recent->fresh()->name)->toBe('Nina Newer')
        ->and(Activity::query()->where('description', 'like', '%Victor%')->exists())->toBeFalse()
        ->and(Activity::query()->where('description', 'like', '%Nina%')->exists())->toBeTrue();

    // A second run finds nothing left to do.
    expect(app(EnquiryRetention::class)->run())->toBe(['enquiries' => 0, 'viewings' => 0, 'activity' => 0]);
});

it('runs once a day with the other automatic jobs', function () {
    Http::preventStrayRequests();
    enquiryFrom($this->home, 'Olivia Old', 13);

    $ran = app(Automation::class)->runDue();

    expect($ran['retention'])->toBe(['enquiries' => 1, 'viewings' => 0, 'activity' => 0])
        ->and(Enquiry::query()->count())->toBe(0)
        ->and(app(Automation::class)->lastRuns()['retention'])->not->toBeNull();

    // Not again until a day has passed.
    enquiryFrom($this->home, 'Oscar Older', 15);
    expect(app(Automation::class)->runDue())->not->toHaveKey('retention');

    $this->travel(25)->hours();
    expect(app(Automation::class)->runDue())->toHaveKey('retention')
        ->and(Enquiry::query()->count())->toBe(0);
});
