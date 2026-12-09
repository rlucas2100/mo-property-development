<?php

namespace App\Services\Analytics\Reports;

use App\Models\ConversionEvent;
use App\Models\Property;
use App\Models\PropertyStatistic;
use App\Models\Room;
use App\Services\Analytics\Period;
use App\Services\Analytics\Traffic;
use App\Support\Catalog;
use App\Support\Money;
use App\Support\Present;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Section 2: which homes and rooms people look at, and how many of them enquire, view and move in. */
class MarketingReport extends Report
{
    private const BANDS = [
        [0, 70000, 'Under £700'],
        [70000, 80000, '£700 to £799'],
        [80000, 90000, '£800 to £899'],
        [90000, 100000, '£900 to £999'],
        [100000, 150000, '£1,000 to £1,499'],
        [150000, 250000, '£1,500 to £2,499'],
        [250000, PHP_INT_MAX, '£2,500 or more'],
    ];

    /** @var Collection<int, Property> */
    private Collection $homes;

    /** @var array<string, array<string, int>> "property:room" => sums */
    private array $stats = [];

    /** @var array<string, int> "property:room" => views in the period before */
    private array $before = [];

    /** @var array<string, array<string, int>> "property:room" => stage => count */
    private array $steps = [];

    public function build(): array
    {
        $this->homes = Property::query()->with(['area', 'rooms'])
            ->when($this->propertyId, fn ($q) => $q->whereKey($this->propertyId))
            ->orderBy('sort_order')->get();

        $this->load();

        $homes = $this->homes->map(fn (Property $home) => $this->homeRow($home))->values();
        $rooms = $this->homes->where('let_type', 'rooms')
            ->flatMap(fn (Property $home) => $home->rooms->map(fn (Room $room) => $this->roomRow($home, $room)))
            ->sortByDesc('views')->values();

        $listingViews = (int) $homes->sum('views');

        return [
            'homes' => $homes->sortByDesc('views')->values()->all(),
            'rooms' => $rooms->all(),
            'engagement' => [
                'views' => $listingViews,
                'gallery' => (int) $homes->sum('gallery'),
                'map' => (int) $homes->sum('map'),
                'tours' => (int) $homes->sum('tours'),
                'enquiryStarts' => (int) $homes->sum('enquiryStarts'),
                'galleryRate' => self::share((int) $homes->sum('gallery'), $listingViews, 1),
                'mapRate' => self::share((int) $homes->sum('map'), $listingViews, 1),
            ],
            'locations' => $this->locations($homes),
            'prices' => $this->prices($rooms),
            'funnel' => $this->funnel(),
            'sources' => $this->sources(),
            'types' => $this->types(),
            'trend' => $this->trend(),
            'underperforming' => $this->underperforming($homes, $rooms),
        ];
    }

    private function load(): void
    {
        $ids = $this->homes->pluck('id');

        $this->real(PropertyStatistic::query())->whereIn('property_id', $ids)->whereBetween('date', $this->period->dates())
            ->selectRaw('property_id, room_id, SUM(views) as views, SUM(visitors) as visitors, SUM(gallery_opens) as gallery, SUM(map_uses) as map,'
                .' SUM(tour_opens) as tours, SUM(enquiry_starts) as enquiry_starts, SUM(engaged_seconds) as secs, SUM(engagements) as engagements')
            ->groupBy('property_id', 'room_id')->get()
            ->each(function ($r) {
                $this->stats[$r->property_id.':'.$r->room_id] = [
                    'views' => (int) $r->views, 'visitors' => (int) $r->visitors, 'gallery' => (int) $r->gallery, 'map' => (int) $r->map,
                    'tours' => (int) $r->tours, 'enquiryStarts' => (int) $r->enquiry_starts, 'secs' => (int) $r->secs, 'engagements' => (int) $r->engagements,
                ];
            });

        $this->real(PropertyStatistic::query())->whereIn('property_id', $ids)->whereBetween('date', $this->period->previous()->dates())
            ->selectRaw('property_id, room_id, SUM(views) as views')->groupBy('property_id', 'room_id')->get()
            ->each(function ($r) {
                $this->before[$r->property_id.':'.$r->room_id] = (int) $r->views;
            });

        $this->real(ConversionEvent::query())->whereIn('property_id', $ids)->whereBetween('occurred_at', $this->period->times())
            ->selectRaw('property_id, COALESCE(room_id, 0) as room, stage, COUNT(*) as n')
            ->groupByRaw('property_id, COALESCE(room_id, 0), stage')->get()
            ->each(function ($r) {
                $this->steps[$r->property_id.':'.$r->room][$r->stage] = (int) $r->n;
            });
    }

    /** Add up the figures for a home (all its pages) or one room. */
    private function sums(int $propertyId, ?int $roomId = null): array
    {
        $keys = $roomId !== null
            ? [$propertyId.':'.$roomId]
            : array_filter(array_unique([...array_keys($this->stats), ...array_keys($this->steps), ...array_keys($this->before)]), fn ($k) => str_starts_with($k, $propertyId.':'));

        $sum = ['views' => 0, 'visitors' => 0, 'gallery' => 0, 'map' => 0, 'tours' => 0, 'enquiryStarts' => 0, 'secs' => 0, 'engagements' => 0, 'before' => 0,
            'enquiry' => 0, 'viewing_booked' => 0, 'viewing_done' => 0, 'tenancy_started' => 0, 'booking_confirmed' => 0];
        foreach ($keys as $key) {
            foreach ($this->stats[$key] ?? [] as $field => $value) {
                $sum[$field] += $value;
            }
            foreach ($this->steps[$key] ?? [] as $stage => $value) {
                $sum[$stage] += $value;
            }
            $sum['before'] += $this->before[$key] ?? 0;
        }

        return $sum;
    }

    private function homeRow(Property $home): array
    {
        $s = $this->sums($home->id);
        $roomsOnMarket = $home->let_type === 'rooms'
            ? $home->rooms->filter(fn (Room $r) => in_array(Present::room($r, $home)['availability']['state'], ['available', 'soon'], true))->count()
            : 0;
        $onMarket = $home->status === 'published' && match (true) {
            $home->letsRooms() => $roomsOnMarket > 0,
            $home->isShortStay(), $home->openForShortStays() => true,
            default => in_array($home->availability, ['available', 'coming_soon'], true) || ($home->available_from?->isFuture() ?? false),
        };

        return [
            'id' => $home->id,
            'name' => $home->name,
            'area' => $home->area?->name,
            'region' => $home->area?->region === 'surrey' ? 'Surrey' : 'London',
            'letType' => $home->let_type,
            'flexible' => $home->isFlexible(),
            'letTypeLabel' => $home->letTypeLabel(),
            'price' => match (true) {
                $home->isShortStay() => $home->nightly_from ? 'From '.Money::format($home->nightly_from, false).' a night' : null,
                $home->letsRooms() => $home->rooms->min('rent_pcm') ? 'Rooms from '.Money::format($home->rooms->min('rent_pcm'), false).' a month' : null,
                $home->isFlexible() => collect([
                    $home->rent_pcm ? Money::format($home->rent_pcm, false).' a month' : null,
                    $home->nightly_from ? 'from '.Money::format($home->nightly_from, false).' a night' : null,
                ])->filter()->implode(' or ') ?: null,
                default => $home->rent_pcm ? Money::format($home->rent_pcm, false).' a month' : null,
            },
            'published' => $home->status === 'published',
            'onMarket' => $onMarket,
            'roomsOnMarket' => $roomsOnMarket,
            'views' => $s['views'],
            'visitors' => $s['visitors'],
            'change' => self::change($s['views'], $s['before']),
            'gallery' => $s['gallery'],
            'map' => $s['map'],
            'tours' => $s['tours'],
            'enquiryStarts' => $s['enquiryStarts'],
            'avgSeconds' => $s['engagements'] ? (int) round($s['secs'] / $s['engagements']) : null,
            'enquiries' => $s['enquiry'],
            'viewings' => $s['viewing_booked'],
            'viewingsDone' => $s['viewing_done'],
            'tenancies' => $s['tenancy_started'],
            'bookings' => $s['booking_confirmed'],
            'conversion' => $s['visitors'] ? round($s['enquiry'] / $s['visitors'] * 100, 1) : null,
            'url' => route('admin.properties.edit', $home),
        ];
    }

    private function roomRow(Property $home, Room $room): array
    {
        $s = $this->sums($home->id, $room->id);
        $state = Present::room($room, $home)['availability'];

        return [
            'id' => $room->id,
            'propertyId' => $home->id,
            'name' => $room->name,
            'home' => $home->name,
            'rent' => $room->rent_pcm,
            'rentLabel' => Money::format($room->rent_pcm, false),
            'availability' => $state['label'],
            'onMarket' => $home->status === 'published' && in_array($state['state'], ['available', 'soon'], true),
            'views' => $s['views'],
            'visitors' => $s['visitors'],
            'change' => self::change($s['views'], $s['before']),
            'gallery' => $s['gallery'],
            'enquiries' => $s['enquiry'],
            'viewings' => $s['viewing_booked'],
            'tenancies' => $s['tenancy_started'],
            'conversion' => $s['visitors'] ? round($s['enquiry'] / $s['visitors'] * 100, 1) : null,
        ];
    }

    /** Views and enquiries by area, and London against Surrey. */
    private function locations(Collection $homes): array
    {
        $byArea = $homes->groupBy(fn ($h) => $h['area'] ?? 'No area chosen')
            ->map(fn (Collection $rows, string $area) => [
                'label' => $area,
                'region' => $rows->first()['region'],
                'homes' => $rows->count(),
                'views' => (int) $rows->sum('views'),
                'enquiries' => (int) $rows->sum('enquiries'),
            ])->sortByDesc('views')->values();

        $byRegion = $homes->groupBy('region')->map(fn (Collection $rows, string $region) => [
            'label' => $region,
            'homes' => $rows->count(),
            'views' => (int) $rows->sum('views'),
            'enquiries' => (int) $rows->sum('enquiries'),
        ])->sortByDesc('views')->values();

        return ['areas' => $byArea->all(), 'regions' => $byRegion->all()];
    }

    /** Which monthly rents people look at and ask about (rooms and whole homes). */
    private function prices(Collection $rooms): array
    {
        $bands = collect(self::BANDS)->map(fn ($b) => ['label' => $b[2], 'min' => $b[0], 'max' => $b[1], 'listings' => 0, 'views' => 0, 'enquiries' => 0])->all();
        $add = function (?int $rent, int $views, int $enquiries) use (&$bands) {
            if (! $rent) {
                return;
            }
            foreach ($bands as $i => $band) {
                if ($rent >= $band['min'] && $rent < $band['max']) {
                    $bands[$i]['listings']++;
                    $bands[$i]['views'] += $views;
                    $bands[$i]['enquiries'] += $enquiries;

                    return;
                }
            }
        };

        foreach ($rooms as $room) {
            $add($room['rent'], $room['views'], $room['enquiries']);
        }
        foreach ($this->homes->where('let_type', 'whole') as $home) {
            $s = $this->sums($home->id);
            $add($home->rent_pcm, $s['views'], $s['enquiry']);
        }

        return collect($bands)->filter(fn ($b) => $b['listings'] > 0)
            ->map(fn ($b) => ['label' => $b['label'], 'listings' => $b['listings'], 'views' => $b['views'], 'enquiries' => $b['enquiries']])
            ->values()->all();
    }

    /**
     * Enquiry -> viewing -> tenancy, and short-stay enquiry -> direct booking, in this period.
     * Landlords asking us to let their homes (2) are in neither.
     */
    private function funnel(): array
    {
        $kind = "CASE WHEN enquiry_type = 'short_stay' THEN 1 WHEN enquiry_type = 'landlord' THEN 2 ELSE 0 END";
        $counts = $this->stepQuery()->selectRaw("stage, {$kind} as short, COUNT(*) as n")
            ->groupByRaw("stage, {$kind}")->get();
        $n = fn (string $stage, ?bool $short = null) => (int) $counts->where('stage', $stage)
            ->when($short !== null, fn ($c) => $c->where('short', $short ? 1 : 0))->sum('n');

        $enquiries = $n('enquiry', false);
        $booked = $n('viewing_booked');
        $done = $n('viewing_done');
        $tenancies = $n('tenancy_started');
        $stayEnquiries = $n('enquiry', true);
        $bookings = $n('booking_confirmed');

        $rate = fn (int $next, int $from) => $from > 0 ? min(100.0, round($next / $from * 100, 1)) : null;

        return [
            'longTerm' => [
                ['stage' => 'enquiry', 'label' => 'Enquiries about renting', 'count' => $enquiries, 'rate' => null],
                ['stage' => 'viewing_booked', 'label' => 'Viewings booked', 'count' => $booked, 'rate' => $rate($booked, $enquiries)],
                ['stage' => 'viewing_done', 'label' => 'Viewings that happened', 'count' => $done, 'rate' => $rate($done, $booked)],
                ['stage' => 'tenancy_started', 'label' => 'New tenancies', 'count' => $tenancies, 'rate' => $rate($tenancies, $done)],
            ],
            'shortStay' => [
                ['stage' => 'enquiry', 'label' => 'Short-stay enquiries', 'count' => $stayEnquiries, 'rate' => null],
                ['stage' => 'booking_confirmed', 'label' => 'Direct bookings', 'count' => $bookings, 'rate' => $rate($bookings, $stayEnquiries)],
            ],
            'enquiryToViewing' => $rate($booked, $enquiries),
            'viewingToTenancy' => $rate($tenancies, $done),
        ];
    }

    private function sources(): array
    {
        $rows = $this->stepQuery()->where('stage', 'enquiry')->selectRaw('channel, COUNT(*) as n')->groupBy('channel')->get();
        $total = (int) $rows->sum('n');

        return $rows->map(fn ($r) => [
            'key' => $r->channel ?? 'unknown',
            'label' => $r->channel ? Traffic::label($r->channel) : 'Not known (statistics not agreed)',
            'count' => (int) $r->n,
            'share' => self::share((int) $r->n, $total, 1),
        ])->sortByDesc('count')->values()->all();
    }

    private function types(): array
    {
        return $this->stepQuery()->where('stage', 'enquiry')->selectRaw('enquiry_type, COUNT(*) as n')->groupBy('enquiry_type')->get()
            ->map(fn ($r) => ['key' => $r->enquiry_type, 'label' => Catalog::label(Catalog::ENQUIRY_TYPES, $r->enquiry_type) ?: 'Other', 'count' => (int) $r->n])
            ->sortByDesc('count')->values()->all();
    }

    /** Enquiries, viewings and tenancies over time. */
    private function trend(): array
    {
        $buckets = $this->period->buckets();
        $series = ['enquiry' => [], 'viewing_booked' => [], 'tenancy_started' => [], 'booking_confirmed' => []];

        foreach ($this->stepQuery()->get(['stage', 'occurred_at']) as $row) {
            if (! isset($series[$row->stage])) {
                continue;
            }
            $at = CarbonImmutable::parse($row->occurred_at);
            $key = $this->period->unit() === 'hour' ? $at->format('H') : $this->period->bucketKey($at->startOfDay());
            $series[$row->stage][$key] = ($series[$row->stage][$key] ?? 0) + 1;
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'long' => array_column($buckets, 'long'),
            'enquiries' => $this->series($series['enquiry']),
            'viewings' => $this->series($series['viewing_booked']),
            'tenancies' => $this->series($series['tenancy_started']),
            'bookings' => $this->series($series['booking_confirmed']),
        ];
    }

    /**
     * Listings on the market that aren't doing as well as they could, each with
     * a reason in plain words and something to try.
     */
    private function underperforming(Collection $homes, Collection $rooms): array
    {
        $listings = collect();
        foreach ($homes->where('onMarket', true) as $home) {
            if ($home['letType'] === 'rooms') {
                foreach ($rooms->where('propertyId', $home['id'])->where('onMarket', true) as $room) {
                    $listings->push(['name' => $room['home'].', '.$room['name'], 'kind' => 'room', 'url' => $home['url']] + $room);
                }
            } else {
                $listings->push(['kind' => 'home'] + $home);
            }
        }
        if ($listings->isEmpty()) {
            return [];
        }

        $medianViews = (float) $listings->pluck('views')->median();
        $totalVisitors = (int) $listings->sum('visitors');
        $averageRate = $totalVisitors ? $listings->sum('enquiries') / $totalVisitors * 100 : 0;
        $best = $listings->filter(fn ($l) => $l['visitors'] >= 20)->sortByDesc('conversion')->first();
        $days = $this->period->days();

        return $listings->map(function (array $l) use ($medianViews, $averageRate, $best, $days) {
            $reason = null;
            $tip = null;

            if ($days >= 7 && $l['views'] < max(5, $medianViews * 0.25)) {
                $reason = 'Not many people are seeing it ('.$l['views'].' views).';
                $tip = 'Share the link on SpareRoom, local Facebook groups or WhatsApp, and check the first photo is bright and clear.';
            } elseif ($l['views'] >= 30 && $l['enquiries'] === 0) {
                $reason = 'Seen '.$l['views'].' times but no enquiries yet.';
                $tip = 'Check the price against similar rooms nearby, add more photos, and make the first line of the description say what is special.';
            } elseif ($l['visitors'] >= 50 && $averageRate > 0 && $l['conversion'] !== null && $l['conversion'] < $averageRate / 2) {
                $reason = 'Fewer enquiries than your other listings ('.$l['conversion'].' per 100 visitors, against '.round($averageRate, 1).' on average).';
                $tip = $best && $best['name'] !== $l['name']
                    ? 'Compare its photos, price and description with '.$best['name'].', which does best.'
                    : 'Compare its photos, price and description with your other listings.';
            } elseif (($l['viewings'] ?? 0) >= 3 && ($l['tenancies'] ?? 0) === 0 && $l['kind'] === 'room') {
                $reason = $l['viewings'].' viewings but nobody has taken it yet.';
                $tip = 'Ask the people who came to view what put them off: it is often the price, the room size or the move-in date.';
            }

            return $reason ? ['name' => $l['name'], 'kind' => $l['kind'], 'views' => $l['views'], 'enquiries' => $l['enquiries'], 'reason' => $reason, 'tip' => $tip, 'url' => $l['url'] ?? null] : null;
        })->filter()->values()->all();
    }

    private function stepQuery()
    {
        return $this->real(ConversionEvent::query())
            ->when($this->propertyId, fn ($q) => $q->where('property_id', $this->propertyId))
            ->whereBetween('occurred_at', $this->period->times());
    }
}
