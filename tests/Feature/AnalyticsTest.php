<?php

use App\Models\AnalyticsDailyStatistic;
use App\Models\AnalyticsEvent;
use App\Models\Booking;
use App\Models\ConversionEvent;
use App\Models\CookiePreference;
use App\Models\Enquiry;
use App\Models\Property;
use App\Models\PropertyStatistic;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Viewing;
use App\Services\Analytics\Aggregator;
use App\Services\Analytics\DeviceInfo;
use App\Services\Analytics\Period;
use App\Services\Analytics\Reports\FinanceReport;
use App\Services\Analytics\Traffic;
use App\Services\RentLedger;
use App\Services\Tenancies;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
| Visitor statistics: only counted when the visitor says yes, never for
| staff, robots or private pages, no IP addresses kept, old data deleted on
| time, and the dashboard and its downloads work for the people allowed.
*/

const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';

beforeEach(function () {
    $this->withoutVite();
    $this->seed([RolesSeeder::class, ContentSeeder::class]);
    config(['analytics.track_local' => true]);   // tests run as "testing", which is normally left out
    $this->withCredentials();                      // send cookies with the JSON requests, as browsers do
    $this->home = Property::query()->where('slug', 'junction-flat')->firstOrFail();
});

function statisticsConsent(bool $yes = true): string
{
    return config('analytics.policy_version').'.'.($yes ? '1' : '0').'.'.Str::uuid();
}

/** What the page's script sends after each page, click or minute spent. */
function sendStatistic(TestCase $test, array $body, array $cookies = [], array $headers = [], string $ip = '81.2.69.160'): TestResponse
{
    return $test->withUnencryptedCookies($cookies)
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->withHeaders($headers + ['Sec-Fetch-Site' => 'same-origin', 'User-Agent' => IPHONE])
        ->postJson(route('analytics.collect'), $body);
}

function cookieValue(TestResponse $response, string $name): string
{
    return (string) $response->getCookie($name, false)?->getValue();
}

function analyticsOwner(): User
{
    $owner = User::factory()->create();
    $owner->assignRole('owner');

    return $owner;
}

it('counts nothing until the visitor says yes', function () {
    $url = route('properties.show', $this->home);

    sendStatistic($this, ['type' => 'page_view', 'url' => $url])
        ->assertNoContent()
        ->assertCookieMissing('tyr_vid');

    sendStatistic($this, ['type' => 'page_view', 'url' => $url], ['tyr_consent' => statisticsConsent(false)])
        ->assertNoContent()
        ->assertCookieMissing('tyr_vid');

    expect(AnalyticsEvent::query()->count())->toBe(0);
});

it('counts a visit after a yes, without keeping the IP address', function () {
    $first = sendStatistic($this, [
        'type' => 'page_view',
        'url' => route('properties.show', $this->home),
        'referrer' => 'https://www.google.co.uk/',
    ], ['tyr_consent' => statisticsConsent()])
        ->assertNoContent()
        ->assertCookie('tyr_vid', null, false)
        ->assertCookie('tyr_sid', null, false);

    $event = AnalyticsEvent::query()->sole();
    expect($event->type)->toBe('page_view')
        ->and($event->path)->toEndWith('/homes/junction-flat')
        ->and((int) $event->property_id)->toBe($this->home->id)
        ->and((bool) $event->is_landing)->toBeTrue()
        ->and($event->channel)->toBe('search')
        ->and($event->referrer)->toBe('google.co.uk')
        ->and($event->device)->toBe('mobile')
        ->and($event->os)->toBe('iOS')
        ->and($event->visitor)->toHaveLength(32)
        ->and($event->visitor)->not->toBe(cookieValue($first, 'tyr_vid'));

    // No IP address, user agent or anything like it is stored.
    expect(json_encode($event->getAttributes()))->not->toContain('81.2.69.160')->not->toContain('iPhone OS');
    expect(Schema::getColumnListing('analytics_events'))->not->toContain('ip')->not->toContain('ip_address')->not->toContain('user_agent');

    // The next page in the same visit isn't a new visit.
    sendStatistic($this, ['type' => 'page_view', 'url' => route('london')], [
        'tyr_vid' => cookieValue($first, 'tyr_vid'),
        'tyr_sid' => cookieValue($first, 'tyr_sid'),
    ]);
    $second = AnalyticsEvent::query()->latest('id')->first();
    expect((bool) $second->is_landing)->toBeFalse()
        ->and($second->channel)->toBe('internal')
        ->and($second->session)->toBe($event->session);

    // Time on a page is capped at half an hour, and unknown kinds of event are ignored.
    sendStatistic($this, ['type' => 'engagement', 'url' => route('london'), 'seconds' => 99999]);
    sendStatistic($this, ['type' => 'keystrokes', 'url' => route('london')]);
    expect(AnalyticsEvent::query()->where('type', 'engagement')->value('value'))->toEqual(1800)
        ->and(AnalyticsEvent::query()->count())->toBe(3);
});

it('leaves out robots, staff, private pages and other websites', function (string $url, array $cookies, array $headers) {
    sendStatistic($this, ['type' => 'page_view', 'url' => $url], $cookies + ['tyr_consent' => statisticsConsent()], $headers)
        ->assertNoContent();

    expect(AnalyticsEvent::query()->count())->toBe(0);
})->with([
    'a search engine robot' => [fn () => route('home'), [], ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']],
    'someone who has signed in on this device' => [fn () => route('home'), ['tyr_staff' => '1'], []],
    'the admin pages' => [fn () => route('admin.dashboard'), [], []],
    'a tenant\'s private page' => [fn () => route('tenant.portal', 'not-a-real-code'), [], []],
    'the sign-in page' => [fn () => route('login'), [], []],
    'a page on another website' => [fn () => 'https://example.com/homes/junction-flat', [], []],
    'a request sent from another website' => [fn () => route('home'), [], ['Sec-Fetch-Site' => 'cross-site']],
]);

it('leaves out visits while the site is being built, and when turned off', function () {
    config(['analytics.track_local' => false]);
    sendStatistic($this, ['type' => 'page_view', 'url' => route('home')], ['tyr_consent' => statisticsConsent()])->assertNoContent();

    config(['analytics.track_local' => true]);
    Settings::put(['analytics_enabled' => false]);
    sendStatistic($this, ['type' => 'page_view', 'url' => route('home')])->assertNoContent();

    expect(AnalyticsEvent::query()->count())->toBe(0);
});

it('remembers the cookie choice, and forgets the visitor who changes their mind', function () {
    $choice = $this->postJson(route('cookies.store'), ['analytics' => true, 'action' => 'accept_all', 'page' => route('home')])
        ->assertOk()
        ->assertJsonPath('consent.analytics', true)
        ->assertCookie('tyr_consent', null, false);

    $consent = cookieValue($choice, 'tyr_consent');
    expect($consent)->toMatch('/^'.preg_quote((string) config('analytics.policy_version'), '/').'\.1\.[0-9a-f-]{36}$/');
    expect(CookiePreference::query()->sole())
        ->analytics->toBeTrue()
        ->action->toBe('accept_all')
        ->page->toEndWith('/'.config('app.prefix'));

    $visit = sendStatistic($this, ['type' => 'page_view', 'url' => route('home')], ['tyr_consent' => $consent]);
    expect(AnalyticsEvent::query()->count())->toBe(1);

    // Turning statistics off deletes what was collected about them.
    $this->withUnencryptedCookies(['tyr_vid' => cookieValue($visit, 'tyr_vid')])
        ->postJson(route('cookies.store'), ['analytics' => false, 'action' => 'custom'])
        ->assertOk()
        ->assertJsonPath('consent.analytics', false)
        ->assertCookieExpired('tyr_vid')
        ->assertCookieExpired('tyr_sid');

    expect(AnalyticsEvent::query()->count())->toBe(0)
        ->and(CookiePreference::query()->latest('id')->value('action'))->toBe('withdraw')
        ->and(CookiePreference::query()->distinct()->count('consent_id'))->toBe(1);

    $this->postJson(route('cookies.store'), ['analytics' => 'perhaps', 'action' => 'accept_all'])->assertUnprocessable();
});

it('shows the cookie banner only to visitors who have not chosen', function () {
    $this->get(route('home'))->assertInertia(fn ($page) => $page
        ->where('analytics.banner', true)
        ->where('analytics.track', false)
        ->where('analytics.consent', null));

    $this->withUnencryptedCookie('tyr_consent', statisticsConsent())
        ->get(route('home'))
        ->assertInertia(fn ($page) => $page
            ->where('analytics.banner', false)
            ->where('analytics.track', true)
            ->where('analytics.consent.analytics', true));

    $this->get(route('cookies'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('site/Cookies', false)
        ->has('essential')
        ->has('statistics'));
});

it('marks people who sign in as staff, so their own visits are never counted', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertCookie('tyr_staff', '1', false);

    $this->actingAs($user)->get(route('home'))->assertInertia(fn ($page) => $page
        ->where('analytics.banner', false)
        ->where('analytics.track', false));
});

it('adds up each day, and keeps the totals after the visits themselves are deleted', function () {
    $day = CarbonImmutable::yesterday();
    $event = fn (array $values) => $values + [
        'type' => 'page_view', 'occurred_at' => $day->setTime(14, 5)->format('Y-m-d H:i:s'),
        'path' => '/mohit/homes/junction-flat', 'route_name' => 'properties.show',
        'property_id' => $this->home->id, 'room_id' => null, 'area_id' => null,
        'visitor' => str_repeat('a', 32), 'session' => str_repeat('b', 32), 'is_landing' => false,
        'channel' => null, 'referrer' => null, 'utm_source' => null, 'utm_medium' => null, 'utm_campaign' => null,
        'device' => 'mobile', 'os' => 'iOS', 'browser' => 'Safari',
        'country' => 'GB', 'region' => 'England', 'city' => 'London', 'lat' => 51.5, 'lng' => -0.1,
        'value' => null, 'is_sample' => false,
    ];
    AnalyticsEvent::query()->insert([
        $event(['is_landing' => true, 'channel' => 'search', 'referrer' => 'google.com']),
        $event(['type' => 'gallery']),
        $event(['type' => 'engagement', 'value' => 40]),
        $event(['visitor' => str_repeat('c', 32), 'session' => str_repeat('d', 32), 'is_landing' => true, 'channel' => 'direct',
            'device' => 'desktop', 'occurred_at' => $day->setTime(20, 30)->format('Y-m-d H:i:s')]),
    ]);

    app(Aggregator::class)->aggregate($day, $day);

    $total = AnalyticsDailyStatistic::query()->where('dimension', 'total')->sole();
    expect($total->views)->toEqual(2)
        ->and($total->visitors)->toEqual(2)
        ->and($total->sessions)->toEqual(2)
        ->and($total->engaged_seconds)->toEqual(40)
        ->and($total->date->toDateString())->toBe($day->toDateString());

    $by = fn (string $dimension) => AnalyticsDailyStatistic::query()->where('dimension', $dimension)->orderBy('key')->pluck('views', 'key')->map(fn ($v) => (int) $v)->all();
    expect($by('channel'))->toBe(['direct' => 1, 'search' => 1])
        ->and($by('device'))->toBe(['desktop' => 1, 'mobile' => 1])
        ->and($by('hour'))->toBe(['14' => 1, '20' => 1])
        ->and($by('city'))->toBe(['GB|England|London' => 2]);

    $listing = PropertyStatistic::query()->sole();
    expect($listing->views)->toEqual(2)->and($listing->gallery_opens)->toEqual(1)->and($listing->engaged_seconds)->toEqual(40);

    // Once the raw visits are deleted, adding up again leaves the totals alone.
    AnalyticsEvent::query()->delete();
    app(Aggregator::class)->aggregate($day, $day);
    expect(AnalyticsDailyStatistic::query()->where('dimension', 'total')->value('views'))->toEqual(2);
});

it('lists only other websites under "Websites that sent visitors"', function () {
    $day = CarbonImmutable::yesterday();
    $visit = fn (string $who, ?string $channel, ?string $referrer) => [
        'type' => 'page_view', 'occurred_at' => $day->setTime(11, 0)->format('Y-m-d H:i:s'),
        'path' => '/mohit', 'route_name' => 'home', 'property_id' => null, 'room_id' => null, 'area_id' => null,
        'visitor' => str_repeat($who, 32), 'session' => str_repeat($who, 32), 'is_landing' => true,
        'channel' => $channel, 'referrer' => $referrer, 'utm_source' => null, 'utm_medium' => null, 'utm_campaign' => null,
        'device' => 'mobile', 'os' => 'iOS', 'browser' => 'Safari',
        'country' => 'GB', 'region' => 'England', 'city' => 'London', 'lat' => 51.5, 'lng' => -0.1,
        'value' => null, 'is_sample' => false,
    ];
    AnalyticsEvent::query()->insert([$visit('a', 'search', 'google.com'), $visit('b', 'direct', null)]);
    app(Aggregator::class)->aggregate($day, $day);
    $this->actingAs(analyticsOwner());

    // The typed-in visit still counts under how people found the website.
    $this->get(route('admin.analytics.index', ['range' => 'week']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->loadDeferredProps(fn ($reload) => $reload
            ->where('data.visitors.referrers', fn ($rows) => collect($rows)->pluck('key')->all() === ['google.com'])
            ->where('data.visitors.channels', fn ($rows) => collect($rows)->pluck('key')->sort()->values()->all() === ['direct', 'search'])));
});

it('deletes old visits, totals and cookie choices on time', function () {
    $raw = fn (CarbonImmutable $at) => ['type' => 'page_view', 'occurred_at' => $at->format('Y-m-d H:i:s'), 'path' => '/mohit', 'visitor' => str_repeat('a', 32), 'session' => str_repeat('b', 32), 'is_sample' => false];
    AnalyticsEvent::query()->insert([$raw(now()->toImmutable()->subDays(Aggregator::rawDays() + 5)), $raw(now()->toImmutable()->subDays(10))]);

    $total = fn (CarbonImmutable $on) => ['date' => $on->toDateString(), 'dimension' => 'total', 'key' => '', 'views' => 5, 'visitors' => 4, 'sessions' => 4, 'engaged_seconds' => 0, 'engagements' => 0, 'is_sample' => false];
    AnalyticsDailyStatistic::query()->insert([$total(today()->toImmutable()->subMonths(Aggregator::summaryMonths() + 1)), $total(today()->toImmutable()->subMonths(2))]);

    $choice = fn (CarbonImmutable $at) => ['consent_id' => (string) Str::uuid(), 'analytics' => true, 'action' => 'accept_all', 'policy_version' => '2026-12', 'created_at' => $at];
    CookiePreference::query()->insert([$choice(now()->toImmutable()->subYears(3)), $choice(now()->toImmutable()->subMonth())]);

    app(Aggregator::class)->prune();

    expect(AnalyticsEvent::query()->count())->toBe(1)
        ->and(AnalyticsDailyStatistic::query()->count())->toBe(1)
        ->and(CookiePreference::query()->count())->toBe(1);
});

it('follows an enquiry from the first visit through to a tenancy', function () {
    $home = Property::query()->where('slug', 'park-flat')->firstOrFail();   // let room by room
    $room = $home->rooms()->firstOrFail();

    // Someone finds the room on SpareRoom and sends an enquiry.
    $visit = sendStatistic($this, [
        'type' => 'page_view',
        'url' => route('rooms.show', [$home, $room]),
        'referrer' => 'https://www.spareroom.co.uk/flatshare/london/clapham_junction',
    ], ['tyr_consent' => statisticsConsent()]);

    $this->withUnencryptedCookies(['tyr_vid' => cookieValue($visit, 'tyr_vid')])
        ->post(route('enquiries.store'), [
            'type' => 'rent', 'property_id' => $home->id, 'room_id' => $room->id,
            'name' => 'Sam Taylor', 'email' => 'sam@example.com',
            'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $enquiry = Enquiry::query()->sole();
    $first = ConversionEvent::query()->where('stage', 'enquiry')->sole();
    expect($first->channel)->toBe('listing')
        ->and($first->referrer)->toBe('spareroom.co.uk')
        ->and((int) $first->enquiry_id)->toBe($enquiry->id);

    // They come to a viewing...
    $viewing = Viewing::query()->create([
        'enquiry_id' => $enquiry->id, 'property_id' => $home->id, 'room_id' => $room->id,
        'name' => 'Sam Taylor', 'starts_at' => now()->addDay()->setTime(18, 0), 'status' => 'booked',
    ]);
    $viewing->update(['status' => 'done']);

    // ...and move in. Starting the tenancy from the enquiry closes the enquiry.
    $tenant = Tenant::query()->create(['first_name' => 'Sam', 'last_name' => 'Taylor', 'email' => 'sam@example.com']);
    app(Tenancies::class)->start([
        'tenant_id' => $tenant->id, 'property_id' => $home->id, 'room_id' => $room->id, 'enquiry_id' => $enquiry->id,
        'starts_on' => today()->addWeek()->toDateString(), 'rent_amount' => 85000, 'rent_frequency' => 'monthly', 'rent_due_day' => 1,
    ]);

    expect(ConversionEvent::query()->orderBy('id')->pluck('stage')->all())
        ->toBe(['enquiry', 'viewing_booked', 'viewing_done', 'tenancy_started']);
    $moved = ConversionEvent::query()->where('stage', 'tenancy_started')->sole();
    expect($moved->channel)->toBe('listing')->and($moved->value)->toEqual(85000)
        ->and($enquiry->fresh()->status)->toBe('closed');

    // The new-tenant form fills itself in from an enquiry.
    $this->actingAs(analyticsOwner())
        ->get(route('admin.tenants.create', ['enquiry' => $enquiry->id]))
        ->assertInertia(fn ($page) => $page
            ->where('initial.enquiry_id', $enquiry->id)
            ->where('initial.first_name', 'Sam')
            ->where('initial.last_name', 'Taylor')
            ->where('initial.room_id', $room->id));
});

it('shows the statistics only to people allowed to see them', function () {
    foreach (['helper', 'viewer'] as $role) {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);

        $this->get(route('admin.analytics.index'))->assertForbidden();
        $this->get(route('admin.analytics.csv'))->assertForbidden();
        $this->get(route('admin.analytics.pdf'))->assertForbidden();
    }

    $manager = User::factory()->create();
    $manager->assignRole('manager');
    $this->actingAs($manager)->get(route('admin.analytics.index'))->assertOk();

    // Statistics without the money: the money section is left out.
    $limited = User::factory()->create();
    $limited->givePermissionTo('view analytics');
    $this->actingAs($limited)
        ->get(route('admin.analytics.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Analytics/Index', false)
            ->where('can.money', false)
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('data.finance', null)
                ->has('data.visitors')
                ->has('data.maintenance')));
});

it('builds the dashboard and both downloads from the sample data, for every date range', function () {
    $this->seed(SampleDataSeeder::class);
    $this->actingAs(analyticsOwner());

    expect(AnalyticsDailyStatistic::query()->where('is_sample', true)->exists())->toBeTrue()
        ->and(ConversionEvent::query()->where('is_sample', true)->where('stage', 'tenancy_started')->exists())->toBeTrue();

    $ranges = [
        ['range' => 'day'], ['range' => 'week'], ['range' => 'month'], ['range' => 'quarter'], ['range' => 'year'],
        ['range' => 'custom', 'from' => today()->subDays(20)->toDateString(), 'to' => today()->toDateString(), 'property' => $this->home->id],
        ['range' => 'month', 'sample' => '0'],
    ];

    foreach ($ranges as $query) {
        $this->get(route('admin.analytics.index', $query))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Analytics/Index', false)
                ->where('filters.range', $query['range'])
                ->where('hasSample', true)
                ->loadDeferredProps(fn ($reload) => $reload
                    ->has('data.visitors.cards')
                    ->has('data.marketing.homes')
                    ->has('data.finance.cards')
                    ->has('data.maintenance.cards')
                    ->has('data.insights')));
    }

    $csv = $this->get(route('admin.analytics.csv', ['range' => 'year']))->assertOk()->streamedContent();
    expect($csv)->toStartWith("\u{FEFF}")->toContain('In plain English');

    $visitorsOnly = $this->get(route('admin.analytics.csv', ['range' => 'year', 'section' => 'visitors']))->assertOk()->streamedContent();
    expect(strlen($visitorsOnly))->toBeLessThan(strlen($csv));

    $pdf = $this->get(route('admin.analytics.pdf', ['range' => 'quarter']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect(substr((string) $pdf->getContent(), 0, 5))->toBe('%PDF-');
});

it('counts a home as empty only from the day it was added', function () {
    $occupancy = fn () => collect((new FinanceReport(Period::preset('year'), null, false, app(RentLedger::class)))->build()['occupancy']['units'])->keyBy('name');

    // Every starter home was added today, so none of them was empty for the year before.
    expect($occupancy()->max('emptyDays'))->toBe(1);

    // A home added 40 days ago counts from then...
    Property::query()->where('slug', 'hill-house')->firstOrFail()->forceFill(['created_at' => today()->subDays(40)])->save();
    // ...and a room let since before it was added here counts from the start of that tenancy.
    $home = Property::query()->where('slug', 'park-flat')->firstOrFail();   // let room by room
    $room = $home->rooms()->firstOrFail();
    $tenant = Tenant::query()->create(['first_name' => 'Sam', 'last_name' => 'Taylor', 'email' => 'sam@example.com']);
    app(Tenancies::class)->start([
        'tenant_id' => $tenant->id, 'property_id' => $home->id, 'room_id' => $room->id,
        'starts_on' => today()->subDays(200)->toDateString(), 'rent_amount' => 85000, 'rent_frequency' => 'monthly', 'rent_due_day' => 1,
    ]);

    $units = $occupancy();
    expect($units['Hill House'])->toMatchArray(['occupiedDays' => 0, 'emptyDays' => 41])
        ->and($units[$home->name.', '.$room->name])->toMatchArray(['occupiedDays' => 201, 'emptyDays' => 0]);
});

it('removes the sample statistics along with the rest of the sample data', function () {
    $this->seed(SampleDataSeeder::class);

    $this->actingAs(analyticsOwner())->delete(route('admin.sample-data.destroy'))->assertRedirect();

    foreach ([AnalyticsEvent::class, AnalyticsDailyStatistic::class, PropertyStatistic::class, ConversionEvent::class, CookiePreference::class] as $model) {
        expect($model::query()->where('is_sample', true)->exists())->toBeFalse();
    }
});

it('makes the sample data again, to fit the homes as they are now', function () {
    $this->seed(SampleDataSeeder::class);
    $tenants = Tenant::query()->where('is_sample', true)->pluck('first_name')->sort()->values()->all();
    // Something made up for the homes as they were before.
    Tenant::query()->create(['first_name' => 'Old', 'last_name' => 'Example', 'email' => 'old@example.com', 'is_sample' => true]);
    $real = Tenant::query()->create(['first_name' => 'Sam', 'last_name' => 'Taylor', 'email' => 'sam@example.com']);

    $this->actingAs(analyticsOwner())
        ->post(route('admin.sample-data.refresh'))
        ->assertRedirect(route('admin.dashboard'));

    $junction = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    expect(Tenant::query()->where('is_sample', true)->pluck('first_name')->sort()->values()->all())->toBe($tenants)
        ->and($real->fresh())->not->toBeNull()
        ->and(Booking::query()->where('property_id', $junction->id)->where('is_sample', true)->exists())->toBeTrue()
        ->and(AnalyticsEvent::query()->where('is_sample', true)->exists())->toBeTrue();
});

it('makes no sample data where there was none', function () {
    $this->actingAs(analyticsOwner())->post(route('admin.sample-data.refresh'))->assertRedirect();

    expect(Tenant::query()->where('is_sample', true)->exists())->toBeFalse()
        ->and(AnalyticsEvent::query()->where('is_sample', true)->exists())->toBeFalse();
});

it('never gets in the way of the website when the statistics fail', function () {
    Schema::drop('analytics_events');
    Schema::drop('conversion_events');

    sendStatistic($this, ['type' => 'page_view', 'url' => route('home')], ['tyr_consent' => statisticsConsent()])->assertNoContent();
    $this->get(route('home'))->assertOk();

    $this->post(route('enquiries.store'), [
        'type' => 'general', 'name' => 'Alex Doe', 'email' => 'alex@example.com', 'message' => 'Do you allow pets?',
        'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect(Enquiry::query()->count())->toBe(1);
});

it('sorts visits by where they came from', function (?string $referrer, array $utm, string $channel) {
    expect(Traffic::classify($referrer, 'localhost', $utm)['channel'])->toBe($channel);
})->with([
    'Google' => ['https://www.google.co.uk/', [], 'search'],
    'SpareRoom' => ['https://www.spareroom.co.uk/flatshare/london', [], 'listing'],
    'Facebook on a phone' => ['https://m.facebook.com/', [], 'social'],
    'Gmail' => ['https://mail.google.com/', [], 'email'],
    'a QR code on a leaflet' => [null, ['utm_source' => 'leaflet', 'utm_medium' => 'qr'], 'campaign'],
    'typed in or a bookmark' => [null, [], 'direct'],
    'our own site' => ['http://localhost/mohit/london', [], 'direct'],
    'another website' => ['https://www.londonblog.example/best-areas', [], 'referral'],
]);

it('sorts devices into broad groups only', function (string $agent, string $device, string $os, string $browser) {
    $request = Request::create('/', 'GET', server: ['HTTP_USER_AGENT' => $agent]);

    expect(DeviceInfo::from($request))->toBe(['device' => $device, 'os' => $os, 'browser' => $browser]);
})->with([
    'iPhone' => [IPHONE, 'mobile', 'iOS', 'Safari'],
    'Android phone' => ['Mozilla/5.0 (Linux; Android 15; Pixel 9) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36', 'mobile', 'Android', 'Chrome'],
    'Samsung tablet' => ['Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/26.0 Chrome/122.0 Safari/537.36', 'tablet', 'Android', 'Samsung Internet'],
    'Windows laptop' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0', 'desktop', 'Windows', 'Edge'],
    'Mac' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14.6; rv:133.0) Gecko/20100101 Firefox/133.0', 'desktop', 'macOS', 'Firefox'],
]);

it('works out date ranges, what to compare them with and how to group them', function () {
    $week = Period::preset('week');
    expect($week->days())->toBe(7)
        ->and($week->to->isSameDay(today()))->toBeTrue()
        ->and($week->previous()->to->isSameDay(today()->subDays(7)))->toBeTrue()
        ->and($week->unit())->toBe('day')
        ->and(Period::preset('day')->unit())->toBe('hour')
        ->and(Period::preset('year')->unit())->toBe('month');

    // Dates in the future and far in the past are brought back into range.
    $custom = Period::fromRequest(Request::create('/', 'GET', ['range' => 'custom', 'from' => '2001-01-01', 'to' => today()->addYear()->toDateString()]));
    expect($custom->to->isSameDay(today()))->toBeTrue()
        ->and($custom->from->greaterThanOrEqualTo(today()->subYears(5)->subDay()))->toBeTrue();

    expect(Period::fromRequest(Request::create('/', 'GET', ['range' => 'nonsense']))->preset)->toBe('month');

    // Months only partly inside the dates say so, so a month that has just started doesn't look like a fall.
    $months = Period::between(CarbonImmutable::parse('2025-12-08'), CarbonImmutable::parse('2026-12-07'))->buckets();
    expect($months)->toHaveCount(13)
        ->and($months[0]['long'])->toBe('8 to 31 December 2025')
        ->and($months[1]['long'])->toBe('January 2026')
        ->and($months[12]['long'])->toBe('1 to 7 December 2026');
});
