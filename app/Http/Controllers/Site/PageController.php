<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\Analytics\Aggregator;
use App\Services\Analytics\Collector;
use App\Services\Analytics\Consent;
use App\Services\ClaudeSummaries;
use App\Support\Catalog;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** The plain pages: help for tenants, for landlords, about us, privacy, cookies, accessibility and credits. */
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

    /**
     * For landlords: letting and looking after their homes for them. Until the fees
     * and the redress scheme are filled in (Admin > Settings) the page only takes
     * interest, because an agent must belong to a redress scheme and publish its
     * fees before taking on any home.
     */
    public function landlords(): Response
    {
        abort_unless((bool) setting('agency_enabled'), 404);

        // One fee a line: "What it's for: the fee, including VAT".
        $fees = collect(preg_split('/\R/', (string) setting('agency_fees')) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->map(function (string $line) {
                $parts = preg_split('/\s*:\s*/', $line, 2) ?: [$line];

                return isset($parts[1]) && $parts[1] !== '' ? ['what' => $parts[0], 'cost' => Str::ucfirst($parts[1])] : ['what' => $line, 'cost' => null];
            })
            ->values();
        $redress = trim((string) setting('agency_redress'));
        $options = fn (array $items) => collect($items)->map(fn ($label, $value) => compact('value', 'label'))->values();

        return Inertia::render('site/Landlords', [
            'open' => $fees->isNotEmpty() && $redress !== '',
            'fees' => $fees,
            'redress' => $redress ?: null,
            'cmp' => trim((string) setting('agency_cmp')) ?: null,
            'cmpUrl' => setting('agency_cmp_url') ?: null,
            'homes' => Property::query()->published()->count(),
            'options' => [
                'services' => $options(Catalog::AGENCY_SERVICES),
                'propertyTypes' => $options(Catalog::PROPERTY_TYPES),
                'situations' => $options(Catalog::AGENCY_SITUATIONS),
            ],
            'started' => Crypt::encryptString((string) now()->timestamp),
        ])->withViewData('seo', Seo::make('Letting and management for landlords', 'We can find a tenant for your home, collect the rent or look after everything, in London and Surrey. Tell us about your home.'));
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
