<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Analytics\Aggregator;
use App\Services\Analytics\Collector;
use App\Services\Analytics\Consent;
use App\Services\ClaudeSummaries;
use App\Support\Catalog;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The plain pages: help for tenants, about us, privacy, cookies, accessibility and credits. */
class PageController extends Controller
{
    public function tenants(): Response
    {
        $targets = (array) setting('response_targets');

        return Inertia::render('site/Tenants', [
            'priorities' => collect(Catalog::PRIORITIES)->map(fn ($p, $key) => [
                'key' => $key,
                'label' => $p['label'],
                'hint' => $p['hint'],
                'hours' => (int) ($targets[$key] ?? 0),
            ])->values(),
            'bankNote' => setting('bank_details_note'),
        ])->withViewData('seo', Seo::make('Help for tenants', 'How to report a repair, what counts as an emergency, paying rent, and your rights as a tenant.'));
    }

    public function about(): Response
    {
        return Inertia::render('site/About')->withViewData('seo', Seo::make('About us', 'A privately owned lettings business with rooms and homes in London and Surrey, managed directly rather than through an agency.'));
    }

    public function privacy(): Response
    {
        return Inertia::render('site/Privacy', [
            'claude' => ClaudeSummaries::configured(),
            'stripe' => filled(config('services.stripe.secret')),
            'statistics' => [
                'enabled' => Collector::enabled(),
                'rawDays' => Aggregator::rawDays(),
                'summaryMonths' => Aggregator::summaryMonths(),
            ],
            'updated' => '9 December 2026',
        ])->withViewData('seo', Seo::make('Privacy', 'What we collect, why, how long we keep it and your rights.'));
    }

    /** What each cookie does, and the switches to change your choice at any time. */
    public function cookies(Request $request): Response
    {
        $names = config('analytics.cookies');
        $sessionHours = (int) round(config('session.lifetime') / 60);

        $essential = [
            ['name' => (string) config('session.cookie'), 'purpose' => 'Keeps forms working and, for staff, keeps you signed in.', 'lasts' => $sessionHours.' hours, or until you close the browser'],
            ['name' => 'XSRF-TOKEN', 'purpose' => 'Stops other websites sending forms in your name.', 'lasts' => $sessionHours.' hours'],
            ['name' => $names['consent'], 'purpose' => 'Remembers your cookie choice, so we don\'t ask on every page.', 'lasts' => 'About 6 months'],
            ['name' => 'appearance', 'purpose' => 'Remembers light or dark colours, if you choose them.', 'lasts' => '1 year'],
            ['name' => $names['staff'], 'purpose' => 'Staff only: leaves our own visits out of the statistics.', 'lasts' => '1 year'],
        ];
        $statistics = [
            ['name' => $names['visitor'], 'purpose' => 'A random code, so a second visit isn\'t counted as a new person. It isn\'t linked to your name.', 'lasts' => 'About 6 months'],
            ['name' => $names['session'], 'purpose' => 'Groups the pages you look at in one visit.', 'lasts' => '30 minutes after your last page'],
        ];

        return Inertia::render('site/Cookies', [
            'essential' => $essential,
            'statistics' => $statistics,
            'storage' => 'Your reading settings (text size, spacing, colours) are kept in your own browser, not sent to us.',
            'enabled' => Collector::enabled(),
            'consent' => Consent::fromRequest($request)?->analytics,
            'retention' => ['rawDays' => Aggregator::rawDays(), 'summaryMonths' => Aggregator::summaryMonths()],
            'geoip' => 'Your town is worked out from your internet address using DB-IP\'s free database. The address itself is never saved.',
            'updated' => '7 December 2026',
        ])->withViewData('seo', Seo::make('Cookies', 'The few cookies this site uses, and how to change your choice at any time.'));
    }

    public function accessibility(): Response
    {
        return Inertia::render('site/Accessibility')->withViewData('seo', Seo::make('Accessibility', 'Reading settings, read aloud and how we make this site easy to use.'));
    }

    public function credits(): Response
    {
        return Inertia::render('site/Credits')->withViewData('seo', Seo::make('Credits', 'Who made this site, and the maps, fonts and software it uses.'));
    }
}
