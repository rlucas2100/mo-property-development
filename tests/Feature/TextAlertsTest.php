<?php

use App\Mail\AdminAlert;
use App\Mail\DailyDigest;
use App\Models\Enquiry;
use App\Models\Issue;
use App\Models\Property;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Automation;
use App\Services\Sms\SmsText;
use App\Services\Sms\Texts;
use App\Support\AlertSettings;
use App\Support\Phone;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/*
| Text message alerts: only to confirmed numbers, only the kinds each person
| chose and may see, quiet hours, bursts combined, a monthly limit, retries,
| no contact details in texts, and a text problem never breaks the site.
*/

const TWILIO_SID = 'AC11111111111111111111111111111111';

beforeEach(function () {
    $this->withoutVite();
    $this->seed([RolesSeeder::class, ContentSeeder::class]);
    config([
        'services.sms.provider' => 'twilio',
        'services.sms.from' => '+447700900000',
        'services.twilio.sid' => TWILIO_SID,
        'services.twilio.token' => 'test-token',
    ]);
    $this->travelTo(CarbonImmutable::parse('2026-12-07 14:00', 'Europe/London'));   // a Monday afternoon
    $this->owner = textingUser('owner', '07700 900123');
});

function twilioAccepts(): void
{
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM22222222222222222222222222222222', 'status' => 'queued', 'num_segments' => '1'], 201)]);
}

/** Someone who has confirmed their number and turned text alerts on. */
function textingUser(string $role, string $phone, array $alerts = []): User
{
    $user = User::factory()->create(['phone' => $phone]);
    $user->assignRole($role);
    AlertSettings::save($user, array_replace_recursive(AlertSettings::defaults(), ['texts' => true, 'verified' => Phone::e164($phone)], $alerts));

    return $user->fresh();
}

/** @return list<string> */
function textedNumbers(): array
{
    return collect(Http::recorded())->map(fn ($pair) => $pair[0]['To'])->sort()->values()->all();
}

it('texts about a new enquiry without the enquirer\'s surname or contact details', function () {
    twilioAccepts();
    $room = Property::query()->where('slug', 'junction-flat')->firstOrFail()->rooms()->firstOrFail();

    $this->post(route('enquiries.store'), [
        'type' => 'rent', 'property_id' => $room->property_id, 'room_id' => $room->id,
        'name' => 'Sam Taylor', 'email' => 'sam@example.com', 'phone' => '07700 900777',
        'message' => 'Hi, is the room still free?',
        'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
    ])->assertSessionHasNoErrors()->assertRedirect();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/'.TWILIO_SID.'/Messages.json'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode(TWILIO_SID.':test-token'))
        && $request['To'] === '+447700900123'
        && $request['From'] === '+447700900000'
        && str_starts_with($request['Body'], setting('brand_name').': New enquiry from Sam about '.$room->name)
        && ! str_contains($request['Body'], 'Taylor')
        && ! str_contains($request['Body'], 'sam@example.com')
        && ! str_contains($request['Body'], '900777')
        && ! str_contains($request['Body'], 'still free'));

    expect(SmsMessage::query()->sole())
        ->kind->toBe('enquiry')
        ->status->toBe('sent')
        ->provider_id->toBe('SM22222222222222222222222222222222');
});

it('only texts people who confirmed their number, turned texts on and may see that kind of alert', function () {
    twilioAccepts();
    textingUser('viewer', '07700 900200');                                     // viewers don't deal with repairs
    textingUser('manager', '07700 900300')->forceFill(['phone' => '07700 900301'])->save();   // changed since confirming
    textingUser('manager', '07700 900400', ['texts' => false]);
    textingUser('manager', '07700 900500', ['kinds' => ['urgent_repair' => false]]);
    textingUser('helper', '07700 900600');

    app(Texts::class)->alert('urgent_repair', 'Urgent from Leo: no hot water.', 'https://example.test/r');

    expect(textedNumbers())->toBe(['+447700900123', '+447700900600']);
});

it('holds ordinary alerts in quiet hours, then sends one text for them all', function () {
    twilioAccepts();
    $texts = app(Texts::class);

    $this->travelTo(CarbonImmutable::parse('2026-12-07 23:15', 'Europe/London'));
    $texts->alert('enquiry', 'New enquiry from Ana about Room 1.', 'https://example.test/a');
    $texts->alert('enquiry', 'New enquiry from Ben about Room 2.', 'https://example.test/b');
    $texts->alert('short_stay', 'Short stay request from Cara.', 'https://example.test/c');

    Http::assertNothingSent();
    expect(SmsMessage::query()->where('status', 'waiting')->count())->toBe(3)
        ->and(SmsMessage::query()->first()->send_after->format('Y-m-d H:i'))->toBe('2026-12-08 08:00');

    $this->travelTo(CarbonImmutable::parse('2026-12-08 07:30', 'Europe/London'));
    $texts->sendWaiting();
    Http::assertNothingSent();

    $this->travelTo(CarbonImmutable::parse('2026-12-08 08:05', 'Europe/London'));
    $texts->sendWaiting();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_contains($request['Body'], 'While you were away: 2 new enquiries and 1 short stay request.'));
    expect(SmsMessage::query()->where('status', 'combined')->count())->toBe(3)
        ->and(SmsMessage::query()->where('kind', 'summary')->value('status'))->toBe('sent');
});

it('texts about an emergency at night, unless asked not to', function () {
    twilioAccepts();
    $this->travelTo(CarbonImmutable::parse('2026-12-08 02:10', 'Europe/London'));

    app(Texts::class)->alert('urgent_repair', 'Emergency from Ella: water through the ceiling.', 'https://example.test/x', urgent: true);
    Http::assertSentCount(1);

    AlertSettings::save($this->owner, ['urgent_at_night' => false] + AlertSettings::for($this->owner));
    app(Texts::class)->alert('urgent_repair', 'Emergency from Ella: still leaking.', 'https://example.test/x', urgent: true);

    Http::assertSentCount(1);
    expect(SmsMessage::query()->latest('id')->value('status'))->toBe('waiting');
});

it('groups a burst of alerts instead of sending a text for each one', function () {
    twilioAccepts();
    $texts = app(Texts::class);

    foreach (range(1, Texts::PER_HOUR + 2) as $i) {
        $texts->alert('enquiry', "New enquiry number {$i}.", null);
    }
    Http::assertSentCount(Texts::PER_HOUR);
    expect(SmsMessage::query()->where('status', 'waiting')->count())->toBe(2);

    $this->travel(21)->minutes();
    $texts->sendWaiting();

    Http::assertSentCount(Texts::PER_HOUR + 1);
    Http::assertSent(fn (Request $request) => str_contains($request['Body'], '2 new enquiries'));
});

it('stops at the monthly limit and says so once, by email', function () {
    twilioAccepts();
    Mail::fake();
    Settings::put(['sms_monthly_cap' => 2]);

    foreach (range(1, 4) as $i) {
        app(Texts::class)->alert('urgent_repair', "Urgent repair {$i}.", null, urgent: true);
    }

    Http::assertSentCount(2);
    expect(SmsMessage::query()->where('status', 'skipped')->count())->toBe(2);
    Mail::assertQueued(AdminAlert::class, fn (AdminAlert $mail) => str_contains($mail->heading, 'paused'));
    Mail::assertQueuedCount(1);
});

it('confirms a mobile number with a code before texting it', function () {
    twilioAccepts();
    $user = User::factory()->create();
    $user->assignRole('manager');
    $this->actingAs($user);

    $this->post(route('alerts.code'), ['phone' => '0770 090 0456'])->assertSessionHasNoErrors()->assertRedirect();

    [$request] = Http::recorded()[0];
    expect($request['To'])->toBe('+447700900456');
    preg_match('/\b(\d{6})\b/', $request['Body'], $match);

    $this->put(route('alerts.update'), ['texts' => true])->assertSessionHasErrors('texts');
    $this->post(route('alerts.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post(route('alerts.confirm'), ['code' => $match[1]])->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->phone)->toBe('07700 900456')
        ->and(AlertSettings::for($user)['verified'])->toBe('+447700900456')
        ->and(AlertSettings::for($user)['texts'])->toBeTrue();

    $this->put(route('alerts.update'), ['kinds' => ['repair' => true], 'quiet_from' => '22:30', 'quiet_to' => '07:00'])->assertSessionHasNoErrors();
    expect(AlertSettings::for($user->fresh()))
        ->kinds->toMatchArray(['repair' => true, 'urgent_repair' => true])
        ->quiet_from->toBe('22:30');

    $this->delete(route('alerts.forget'));
    expect(AlertSettings::confirmedNumber($user->fresh()))->toBeNull();
});

it('never lets a text problem stop an enquiry, and tries the text again', function () {
    Http::fakeSequence('api.twilio.com/*')
        ->push(['message' => 'Service temporarily unavailable', 'code' => 20500], 503)
        ->push(['sid' => 'SM33333333333333333333333333333333', 'num_segments' => '1'], 201);

    $this->post(route('enquiries.store'), [
        'type' => 'general', 'name' => 'Alex', 'email' => 'alex@example.com', 'message' => 'Do you allow pets?',
        'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect(Enquiry::query()->count())->toBe(1);
    $sms = SmsMessage::query()->sole();
    expect($sms->status)->toBe('failed')
        ->and($sms->error)->toContain('Service temporarily unavailable')
        ->and($sms->attempts)->toBe(1);

    app(Texts::class)->sendWaiting();
    expect($sms->fresh())->status->toBe('sent')->attempts->toBe(2);
});

it('sends nothing when texts are switched off or not set up', function () {
    twilioAccepts();

    Settings::put(['sms_enabled' => false]);
    app(Texts::class)->alert('enquiry', 'New enquiry.', null);

    Settings::put(['sms_enabled' => true]);
    config(['services.sms.provider' => null]);
    app(Texts::class)->alert('enquiry', 'New enquiry.', null);

    Http::assertNothingSent();
    expect(SmsMessage::query()->count())->toBe(0);
});

it('sends the morning summary after quiet hours, as counts without names', function () {
    twilioAccepts();
    Settings::put(['digest_enabled' => false]);   // texts only, no email
    AlertSettings::save($this->owner, array_replace_recursive(AlertSettings::for($this->owner), ['kinds' => ['digest' => true]]));
    Issue::query()->create([
        'reference' => 'R-0001', 'kind' => 'repair', 'category' => 'heating', 'title' => 'No heating at all',
        'description' => 'The boiler shows an error.', 'priority' => 'urgent', 'status' => 'new',
        'property_id' => Property::query()->where('slug', 'junction-flat')->value('id'), 'reported_at' => now(),
    ]);

    $this->travelTo(CarbonImmutable::parse('2026-12-08 07:10', 'Europe/London'));
    app(Automation::class)->runDue();
    Http::assertNothingSent();

    $this->travelTo(CarbonImmutable::parse('2026-12-08 08:02', 'Europe/London'));
    app(Texts::class)->sendWaiting();

    Http::assertSent(fn (Request $request) => str_contains($request['Body'], 'Good morning. Needs you: 1 urgent repair')
        && ! str_contains($request['Body'], 'No heating'));
});

it('shows each person their alerts, and the owner how texts are going', function () {
    twilioAccepts();
    $this->actingAs($this->owner)
        ->get(route('alerts.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/Alerts', false)
            ->where('confirmed', true)
            ->where('phone', '07700 900123')
            ->where('service.ready', true)
            ->has('kinds', count(AlertSettings::KINDS)));

    app(Texts::class)->alert('enquiry', 'New enquiry from Ana.', null);

    $this->get(route('admin.settings.edit'))->assertInertia(fn ($page) => $page
        ->where('sms.provider', 'twilio')
        ->where('sms.ready', true)
        ->where('sms.month.texts', 1)
        ->where('sms.people.0.name', $this->owner->name));

    $this->post(route('alerts.test'))->assertRedirect();
    Http::assertSent(fn (Request $request) => str_contains($request['Body'], 'This is a test'));
});

it('keeps texts to plain letters, and to one text where it can', function () {
    $text = SmsText::make('Zoë’s “boiler” isn’t working 🔥 – no hot water…', 'https://example.test/admin/issues/12', 'Tyrian Homes');
    expect($text)->toBe('Tyrian Homes: Zoe\'s "boiler" isn\'t working - no hot water... https://example.test/admin/issues/12')
        ->and(SmsText::segments($text))->toBe(1);

    $long = SmsText::make(str_repeat('A very long message about a repair. ', 20), 'https://example.test/admin/issues/12', 'Tyrian Homes');
    expect(SmsText::length($long))->toBeLessThanOrEqual(160)
        ->and($long)->toEndWith('... https://example.test/admin/issues/12')
        ->and(SmsText::segments($long))->toBe(1);

    expect(DailyDigest::textLine(['sections' => ['today' => [['kind' => 'viewing'], ['kind' => 'booking']]]]))
        ->toBe('Good morning. Nothing urgent. Today: 2 things in the diary.');
});

it('understands mobile numbers however they are typed', function (?string $typed, ?string $e164) {
    expect(Phone::e164($typed))->toBe($e164);
})->with([
    ['07700 900123', '+447700900123'],
    ['+44 (0)7700 900123', '+447700900123'],
    ['447700900123', '+447700900123'],
    ['0044 7700 900123', '+447700900123'],
    ['+33 6 12 34 56 78', '+33612345678'],
    ['call me', null],
    ['', null],
    [null, null],
]);
