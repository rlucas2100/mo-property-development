<?php

namespace Database\Seeders;

use App\Models\AnalyticsEvent;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Contact;
use App\Models\ConversionEvent;
use App\Models\CookiePreference;
use App\Models\Enquiry;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Viewing;
use App\Services\Analytics\Aggregator;
use App\Services\Analytics\Dashboard;
use App\Services\Reminders;
use App\Services\RentLedger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Thirteen months of made-up history for the Statistics page: website visits
 * (with the seasons a London rooms business really has: busy August and
 * September, a January bump, a quiet December), enquiries and viewings, a
 * room that changed hands, short stays at the cottage and Junction Flat,
 * repairs and bills. Every row is marked is_sample, so Admin > Settings removes it all with the rest of the
 * sample data. Runs after SampleDataSeeder, and the numbers are the same
 * every time (a fixed random seed), apart from the dates moving with today.
 *
 * Names use example.com email addresses and Ofcom's drama phone numbers.
 */
class AnalyticsDemoSeeder extends Seeder
{
    private CarbonImmutable $today;

    private CarbonImmutable $start;

    /** @var Collection<string, Property> */
    private Collection $homes;

    /** @var array<string, Contact> by trade */
    private array $trades = [];

    /** @var list<array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}> when each room was advertised: [from, to, "slug/room"] */
    private array $advertised = [];

    private int $people = 0;

    public function run(): void
    {
        if (AnalyticsEvent::query()->where('is_sample', true)->exists() || Tenant::query()->where('is_sample', true)->where('email', 'leo.martins@example.com')->exists()) {
            return;
        }

        $this->homes = Property::query()->with(['rooms', 'area'])->whereIn('slug', SampleDataSeeder::HOMES)->get()->keyBy('slug');
        if ($this->homes->count() < count(SampleDataSeeder::HOMES)) {
            $this->command?->warn('The statistics demo needs the starter homes: run the ContentSeeder first.');

            return;
        }

        @set_time_limit(300);
        mt_srand(20261207);

        $this->today = CarbonImmutable::today();
        $this->start = $this->today->subDays(max(14, (int) config('analytics.demo_days', 395)) - 1);
        $this->trades = $this->contacts();

        $clock = microtime(true);
        $step = function (string $what) use (&$clock) {
            $this->command?->line(sprintf('  Statistics demo: %s (%.1fs)', $what, microtime(true) - $clock));
            $clock = microtime(true);
        };

        DB::transaction(function () use ($step) {
            $this->roomHistory();
            $this->enquiriesAndViewings();
            $step('enquiries and viewings');
            $this->cottageStays();
            $this->flatStays();
            $this->repairs();
            $this->bills();
            $step('stays, repairs and bills');
        });

        DB::transaction(fn () => $this->visits());
        $step('website visits');

        $aggregator = app(Aggregator::class);
        for ($from = $this->start; $from->lte($this->today); $from = $from->addDays(31)) {
            $aggregator->aggregate($from, $from->addDays(30)->min($this->today));
        }
        $step('daily totals');
        $aggregator->prune();
        $step('tidy up');

        app(Reminders::class)->sync();
        Dashboard::flush();
    }

    // ---------------------------------------------------------------- lettings

    /**
     * Ravenscourt Flat Room 1 changed hands about a year ago (Chloe out, Leo
     * in, from an enquiry through the website), and Leo has now given notice,
     * so the room is advertised again.
     */
    private function roomHistory(): void
    {
        $flat = $this->homes['ravenscourt-flat'];
        $room = $flat->rooms->firstWhere('slug', 'room-1');
        if (! $room) {
            return;
        }

        $chloeEnds = $this->today->subMonthsNoOverflow(11)->startOfMonth()->subDay();
        $leoStarts = $chloeEnds->addDays(10);
        $leoEnds = ($room->available_from ? CarbonImmutable::parse($room->available_from) : $this->today->addMonthNoOverflow()->startOfMonth()->addDays(8))->subDay();
        $leoNotice = $this->today->subDays(25);

        $this->advertised[] = [$chloeEnds->subDays(45), $leoStarts->subDay(), 'ravenscourt-flat/room-1'];
        $this->advertised[] = [$leoNotice, $this->today, 'ravenscourt-flat/room-1'];
        $this->advertised[] = [$this->today->subDays(2), $this->today, 'park-flat/room-2'];

        // Chloe: in before the year began, so only her last few months show.
        $chloeStarts = $chloeEnds->startOfMonth()->subMonthsNoOverflow(14);
        $chloe = $this->tenancy(
            ['first_name' => 'Chloe', 'last_name' => 'Bennett', 'phone' => '07700 900611', 'email' => 'chloe.bennett@example.com', 'right_to_rent_checked_on' => $chloeStarts->subDays(8)->toDateString(), 'notes' => 'Moved out to buy a flat with her partner. [demo]'],
            ['property_id' => $flat->id, 'room_id' => $room->id, 'starts_on' => $chloeStarts->toDateString(), 'ends_on' => $chloeEnds->toDateString(), 'status' => 'ended', 'rent_amount' => 95000, 'rent_due_day' => 1, 'deposit_amount' => 109600, 'deposit_scheme' => 'dps', 'deposit_reference' => 'DPS-SAMPLE-1210', 'notes' => 'Left the room in good order. Deposit returned in full. [demo]'],
        );
        $this->payRent($chloe);

        // Leo: found the room through SpareRoom and the website, viewed, moved in.
        $enquiryAt = $chloeEnds->subDays(31)->setTime(20, 14);
        $enquiry = Enquiry::query()->create([
            'type' => 'rent', 'property_id' => $flat->id, 'room_id' => $room->id,
            'name' => 'Leo Martins', 'email' => 'leo.martins@example.com', 'phone' => '07700 900612',
            'message' => "Hi, I'm starting a job at a design studio in Hammersmith in January. Is Room 1 still free from early January? I'd love to see it.",
            'move_in_on' => $leoStarts->toDateString(), 'status' => 'closed', 'notes' => 'Became the tenant.',
            'created_at' => $enquiryAt, 'updated_at' => $leoStarts, 'is_sample' => true,
        ]);
        $this->attribute($enquiry, 'listing', 'spareroom.co.uk');
        Viewing::query()->create([
            'enquiry_id' => $enquiry->id, 'property_id' => $flat->id, 'room_id' => $room->id,
            'name' => 'Leo Martins', 'phone' => '07700 900612', 'email' => 'leo.martins@example.com',
            'starts_at' => $enquiryAt->addDays(3)->setTime(18, 30), 'minutes' => 20, 'status' => 'done',
            'notes' => 'Liked the light. Asked about the broadband speed.', 'created_at' => $enquiryAt->addDay(), 'updated_at' => $enquiryAt->addDays(3), 'is_sample' => true,
        ]);

        $leo = $this->tenancy(
            ['first_name' => 'Leo', 'last_name' => 'Martins', 'phone' => '07700 900612', 'email' => 'leo.martins@example.com', 'emergency_name' => 'Ana Martins (mum)', 'emergency_phone' => '07700 900613', 'right_to_rent_checked_on' => $leoStarts->subDays(6)->toDateString(), 'notes' => 'Graphic designer. [demo]'],
            ['property_id' => $flat->id, 'room_id' => $room->id, 'enquiry_id' => $enquiry->id, 'starts_on' => $leoStarts->toDateString(), 'ends_on' => $leoEnds->toDateString(), 'status' => 'ending', 'notice_received_on' => $leoNotice->toDateString(), 'rent_amount' => 100000, 'rent_due_day' => 10, 'deposit_amount' => 115300, 'deposit_received_on' => $leoStarts->subDays(5)->toDateString(), 'deposit_scheme' => 'tds', 'deposit_reference' => 'TDS-SAMPLE-3307', 'deposit_protected_on' => $leoStarts->addDays(6)->toDateString(), 'prescribed_info_served_on' => $leoStarts->addDays(6)->toDateString(), 'info_sheet_served_on' => $leoStarts->toDateString(), 'gas_cert_served_on' => $leoStarts->toDateString(), 'eicr_served_on' => $leoStarts->toDateString(), 'epc_served_on' => $leoStarts->toDateString(), 'notes' => 'Moving to Manchester for work. Flexible about the exact leaving date. [demo]'],
        );
        $leo->issuePortalToken();
        $this->payRent($leo, lateEvery: 5);
    }

    private function tenancy(array $person, array $tenancy): Tenancy
    {
        $tenant = Tenant::query()->create($person + ['is_sample' => true]);
        $t = Tenancy::query()->create($tenancy + ['tenant_id' => $tenant->id, 'is_sample' => true]);
        app(RentLedger::class)->generate($t, CarbonImmutable::parse($t->ends_on ?? $this->today)->min($this->today->addDays(7)));

        return $t;
    }

    /** Pay every charge that's fallen due: on the day, the day after, or (now and then) a week late. */
    private function payRent(Tenancy $tenancy, int $lateEvery = 0): void
    {
        $charges = $tenancy->charges()->where('due_on', '<=', $this->today->toDateString())->orderBy('due_on')->get();
        $rows = [];
        foreach ($charges as $i => $charge) {
            $late = $lateEvery && $i > 0 && $i % $lateEvery === 0;
            $rows[] = [
                'tenancy_id' => $tenancy->id, 'amount' => $charge->amount,
                'paid_on' => $charge->due_on->addDays($late ? 7 : ($i % 3 === 0 ? 0 : 1))->min($this->today)->toDateString(),
                'method' => 'standing_order', 'reference' => strtoupper($tenancy->tenant->last_name).' RENT',
                'note' => $late ? 'Paid a week late: forgot to move the standing order after changing banks.' : null,
                'is_sample' => true, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        Payment::query()->insert($rows);
    }

    // ---------------------------------------------------------------- enquiries

    /**
     * Enquiries come in when a room is advertised (more in August and
     * September), with a trickle of general questions all year. About two
     * in five room enquiries book a viewing; most of those turn up.
     */
    private function enquiriesAndViewings(): void
    {
        $general = [
            ['hill-house', 'Does Hill House come up for rent often? We are a family of four looking near Clapham Common.'],
            ['ravenscourt-flat', 'Do you have any rooms coming up in the new year? I work at Charing Cross Hospital and need something nearby.'],
            ['park-flat', 'Are couples allowed in the rooms at Park Flat?'],
            ['junction-flat', 'Could we rent Junction Flat for two or three months while our house is being renovated?'],
            [null, 'Is there anywhere to leave a bike at the Clapham flats?'],
            ['hill-house', 'Is the house near a primary school, and is there a garden?'],
            [null, 'Do you accept guarantors for people starting a new job?'],
        ];

        for ($day = $this->start; $day->lt($this->today->subDays(2)); $day = $day->addDay()) {
            $season = self::season($day->month);

            foreach ($this->advertised as [$from, $to, $where]) {
                if (! $day->betweenIncluded($from, $to) || str_starts_with($where, 'park-flat')) {
                    continue;
                }
                for ($k = $this->poisson(0.5 * $season); $k > 0; $k--) {
                    $this->roomEnquiry($day, $where, $to);
                }
            }

            if ($this->chance(0.045 * $season)) {
                [$slug, $text] = $general[mt_rand(0, count($general) - 1)];
                $this->enquiry($day, 'general', $slug ? $this->homes[$slug] : null, null, $text);
            }
        }
    }

    private function roomEnquiry(CarbonImmutable $day, string $where, CarbonImmutable $advertEnds): void
    {
        [$slug, $roomSlug] = explode('/', $where);
        $home = $this->homes[$slug];
        $room = $home->rooms->firstWhere('slug', $roomSlug);
        $jobs = ['a nurse at St Thomas\'', 'a junior doctor', 'a primary school teacher', 'a software developer', 'a chef', 'an accountant', 'a physiotherapist', 'a civil engineer', 'a paramedic', 'a PhD student at Imperial', 'a barista and part-time student', 'a lawyer'];
        $texts = [
            fn () => 'Hi, is '.$room->name.' still available? I\'m '.$jobs[mt_rand(0, count($jobs) - 1)].' and would like to move in around '.$advertEnds->addDays(mt_rand(1, 20))->format('j F').'.',
            fn () => 'Hello, I saw the room on SpareRoom. Could I come and see it this week? I work nearby.',
            fn () => 'Hi there, I\'m moving to London for work. Is the room still free, and are bills included in the rent?',
            fn () => 'Is '.$room->name.' available from '.$advertEnds->addDays(mt_rand(1, 14))->format('j F').'? I\'m quiet, a non-smoker and work full time.',
            fn () => 'Hi, could you tell me a bit about the other people in the flat? I\'d like to view '.$room->name.'.',
        ];
        $enquiry = $this->enquiry($day, $this->chance(0.35) ? 'viewing' : 'rent', $home, $room, $texts[mt_rand(0, count($texts) - 1)](), $advertEnds);

        // About two in five book a viewing a few days later.
        if ($this->chance(0.42)) {
            $at = $day->addDays(mt_rand(1, 5));
            $at = $at->isSaturday() ? $at->setTime(mt_rand(11, 14), [0, 30][mt_rand(0, 1)]) : $at->setTime(mt_rand(18, 19), [0, 30][mt_rand(0, 1)]);
            $status = $at->isFuture() ? 'booked' : $this->pick(['done' => 80, 'no_show' => 12, 'cancelled' => 8]);
            Viewing::query()->create([
                'enquiry_id' => $enquiry->id, 'property_id' => $home->id, 'room_id' => $room->id,
                'name' => $enquiry->name, 'phone' => $enquiry->phone, 'email' => $enquiry->email,
                'starts_at' => $at, 'minutes' => 20, 'status' => $status,
                'notes' => match ($status) {
                    'done' => ['Seemed keen. Will let us know by the weekend.', 'Thought the room was smaller than the photos.', 'Liked it but found somewhere closer to work.', 'Asked if the rent was negotiable.'][mt_rand(0, 3)],
                    'no_show' => 'Didn\'t turn up or answer the phone.',
                    'cancelled' => 'Cancelled: found somewhere else.',
                    default => null,
                },
                'created_at' => $day->addHours(mt_rand(10, 30)), 'updated_at' => $at, 'is_sample' => true,
            ]);
            if ($status !== 'cancelled') {
                $enquiry->forceFill(['status' => $at->isFuture() ? 'viewing' : 'closed'])->saveQuietly();
            }
        }
    }

    private function enquiry(CarbonImmutable $day, string $type, ?Property $home, ?Room $room, string $message, ?CarbonImmutable $moveIn = null, ?array $stay = null): Enquiry
    {
        [$first, $last] = $this->person();
        $at = $day->setTime($this->pick([8 => 1, 9 => 1, 12 => 2, 13 => 2, 18 => 2, 19 => 3, 20 => 4, 21 => 4, 22 => 2]), mt_rand(0, 59));
        $recent = $day->gte($this->today->subDays(10));

        $enquiry = Enquiry::query()->create([
            'type' => $type, 'property_id' => $home?->id, 'room_id' => $room?->id,
            'name' => $first.' '.$last,
            'email' => Str::of($first.'.'.$last)->lower()->replace(['\'', ' '], '')->append(($this->people % 7 === 0 ? (string) $this->people : '').'@example.com')->toString(),
            'phone' => $this->chance(0.7) ? '07700 900'.mt_rand(500, 999) : null,
            'message' => $message,
            'move_in_on' => $moveIn?->addDays(mt_rand(1, 20))->toDateString(),
            'check_in' => $stay['in'] ?? null, 'check_out' => $stay['out'] ?? null, 'guests' => $stay['guests'] ?? null,
            'status' => $recent ? 'replied' : 'closed',
            'created_at' => $at, 'updated_at' => $at->addHours(mt_rand(1, 20)), 'is_sample' => true,
        ]);

        // Where they found us (if they said yes to statistics; about a third don't).
        $channel = $this->chance(0.32) ? null : ($type === 'short_stay'
            ? $this->pick(['search' => 40, 'listing' => 20, 'social' => 15, 'direct' => 15, 'referral' => 10])
            : $this->pick(['listing' => 42, 'search' => 24, 'direct' => 14, 'social' => 14, 'referral' => 4, 'campaign' => 2]));
        $this->attribute($enquiry, $channel, match ($channel) {
            'listing' => $type === 'short_stay' ? 'airbnb.co.uk' : $this->pick(['spareroom.co.uk' => 75, 'openrent.co.uk' => 15, 'rightmove.co.uk' => 10]),
            'search' => $this->pick(['google.com' => 90, 'bing.com' => 10]),
            'social' => $this->pick(['facebook.com' => 50, 'instagram.com' => 35, 'reddit.com' => 15]),
            'referral' => $type === 'short_stay' ? 'tripadvisor.co.uk' : 'linktr.ee',
            'campaign' => 'leaflet',
            default => null,
        });

        return $enquiry;
    }

    /** The lettings step for an enquiry made from the console can't see a visitor, so set where they came from here. */
    private function attribute(Enquiry $enquiry, ?string $channel, ?string $referrer): void
    {
        ConversionEvent::query()->where('enquiry_id', $enquiry->id)->update(['channel' => $channel, 'referrer' => $referrer, 'occurred_at' => $enquiry->created_at]);
    }

    // ---------------------------------------------------------------- short stays

    /** Weekends at the cottage all year (busy in summer and at Christmas), some booked direct after an enquiry. */
    private function cottageStays(): void
    {
        $cottage = $this->homes['surrey-hills-cottage'];
        $until = $this->today->subDays(65);   // the main sample data has the stays after this
        $cleaner = $this->trades['cleaner'] ?? null;
        $rows = ['payments' => [], 'expenses' => []];

        for ($friday = $this->start->next(CarbonImmutable::FRIDAY); $friday->lt($until); $friday = $friday->addWeek()) {
            $christmas = $friday->month === 12 && $friday->day >= 18;
            $chance = $christmas ? 0.9 : match (true) {
                in_array($friday->month, [6, 7, 8], true) => 0.8,
                in_array($friday->month, [4, 5, 9], true) => 0.62,
                in_array($friday->month, [3, 10], true) => 0.45,
                default => 0.28,
            };

            $stays = [];
            if ($this->chance($chance)) {
                $stays[] = [$friday, $this->chance(0.3) ? 3 : 2];
            }
            if (in_array($friday->month, [7, 8], true) && $this->chance(0.35)) {
                $stays[] = [$friday->addDays(3), mt_rand(3, 4)];   // a midweek family stay
            }

            foreach ($stays as [$in, $nights]) {
                $out = $in->addDays($nights);
                if ($out->gte($until)) {
                    continue;
                }
                $platform = $this->pick(['airbnb' => 62, 'direct' => 25, 'booking' => 13]);
                $nightly = ($christmas ? 21000 : match (true) {
                    in_array($in->month, [6, 7, 8], true) => 18500,
                    in_array($in->month, [4, 5, 9], true) => 16000,
                    default => 14500,
                }) + mt_rand(-10, 10) * 100;
                $total = $nights * $nightly + 5500;
                $payout = match ($platform) {
                    'airbnb' => (int) round($total * 0.85),
                    'booking' => (int) round($total * 0.83),
                    default => $total,
                };
                [$first, $last] = $this->person();
                $bookedAt = $in->subDays(mt_rand(14, 60))->setTime(mt_rand(9, 22), mt_rand(0, 59));

                $guests = mt_rand(2, 4);
                if ($platform === 'direct') {
                    $this->enquiry($bookedAt->subDays(mt_rand(1, 4)), 'short_stay', $cottage, null,
                        'Hello, is the cottage free from '.$in->format('j F').' for '.$nights.' nights? There would be '.$guests.' of us.',
                        stay: ['in' => $in->toDateString(), 'out' => $out->toDateString(), 'guests' => $guests]);
                }

                $booking = Booking::query()->create([
                    'property_id' => $cottage->id, 'platform' => $platform, 'status' => 'confirmed',
                    'guest_name' => match ($platform) {
                        'airbnb' => $first.' (Airbnb)',
                        'booking' => 'Booking.com guest',
                        default => $first.' '.$last,
                    },
                    'guests' => $guests, 'check_in' => $in->toDateString(), 'check_out' => $out->toDateString(),
                    'total_amount' => $total, 'payout_amount' => $payout, 'cleaning_fee' => 5500, 'cleaned' => true,
                    'created_at' => $bookedAt, 'updated_at' => $bookedAt, 'is_sample' => true,
                ]);

                $rows['payments'][] = ['booking_id' => $booking->id, 'amount' => $payout,
                    'paid_on' => ($platform === 'direct' ? $bookedAt->addDays(2)->startOfDay() : $in->addDay())->toDateString(),
                    'method' => $platform === 'direct' ? 'bank' : 'platform', 'reference' => $platform === 'direct' ? strtoupper($last).' COTTAGE' : ucfirst($platform).' payout',
                    'is_sample' => true, 'created_at' => now(), 'updated_at' => now()];
                $rows['expenses'][] = ['property_id' => $cottage->id, 'contact_id' => $cleaner?->id, 'category' => 'cleaning', 'description' => 'Changeover clean',
                    'supplier' => $cleaner?->company ?? 'Cleaner', 'amount' => 5500, 'paid_on' => $out->toDateString(), 'is_sample' => true, 'created_at' => now(), 'updated_at' => now()];
                if ($platform !== 'direct') {
                    $rows['expenses'][] = ['property_id' => $cottage->id, 'contact_id' => null, 'category' => 'platform_fees', 'description' => ($platform === 'airbnb' ? 'Airbnb' : 'Booking.com').' fee for '.$in->format('j M').' stay',
                        'supplier' => $platform === 'airbnb' ? 'Airbnb' : 'Booking.com', 'amount' => $total - $payout, 'paid_on' => $in->addDay()->toDateString(), 'is_sample' => true, 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }

        // People who asked about a stay but didn't book.
        for ($day = $this->start; $day->lt($this->today->subDays(3)); $day = $day->addDay()) {
            if ($this->chance(in_array($day->month, [4, 5, 6, 7, 8], true) ? 0.07 : 0.03)) {
                $in = $day->addDays(mt_rand(10, 70))->next(CarbonImmutable::FRIDAY);
                $this->enquiry($day, 'short_stay', $cottage, null, ['Is the cottage dog friendly? We\'re looking at the weekend of '.$in->format('j F').'.', 'Hi, what is the price for two nights from '.$in->format('j F').'? It\'s for an anniversary.', 'Is there a minimum stay in the summer holidays?'][mt_rand(0, 2)],
                    stay: ['in' => $in->toDateString(), 'out' => $in->addDays(2)->toDateString(), 'guests' => 2]);
            }
        }

        foreach (array_chunk($rows['payments'], 200) as $chunk) {
            Payment::query()->insert($chunk);
        }
        foreach (array_chunk($rows['expenses'], 200) as $chunk) {
            Expense::query()->insert($chunk);
        }
    }

    /**
     * Junction Flat, rented by the month or booked for short stays: stays of
     * three nights or more, busiest in summer and at Christmas, never more
     * than 80 nights in a calendar year (counting the main sample data's
     * stays near today), so it stays under London's 90-night limit.
     */
    private function flatStays(): void
    {
        $flat = $this->homes['junction-flat'];
        $until = $this->today->subDays(50);   // the main sample data has the stays after this
        $cleaner = Contact::query()->where('is_sample', true)->where('company', 'Clean Sweep SW11')->first();
        $cap = 80;
        $rows = ['payments' => [], 'expenses' => []];

        $nights = [];   // nights booked in each calendar year
        foreach (Booking::query()->where('property_id', $flat->id)->where('status', 'confirmed')->get(['check_in', 'check_out']) as $b) {
            for ($d = CarbonImmutable::parse($b->check_in); $d->lt(CarbonImmutable::parse($b->check_out)); $d = $d->addDay()) {
                $nights[$d->year] = ($nights[$d->year] ?? 0) + 1;
            }
        }

        $free = $this->start;
        for ($in = $this->start->next(CarbonImmutable::THURSDAY); $in->lt($until); $in = $in->addDays(mt_rand(4, 11))) {
            $summer = in_array($in->month, [7, 8], true);
            $chance = match (true) {
                $summer => 0.75,
                in_array($in->month, [5, 6, 9], true) => 0.55,
                $in->month === 4, $in->month === 12 && $in->day >= 18 => 0.5,
                default => 0.22,
            };
            if ($in->lt($free) || ! $this->chance($chance)) {
                continue;
            }

            $stay = mt_rand(3, $summer ? 7 : 5);
            $out = $in->addDays($stay);
            if ($out->gte($until)) {
                break;
            }
            $byYear = [];
            for ($d = $in; $d->lt($out); $d = $d->addDay()) {
                $byYear[$d->year] = ($byYear[$d->year] ?? 0) + 1;
            }
            foreach ($byYear as $year => $n) {
                if (($nights[$year] ?? 0) + $n > $cap) {
                    continue 2;
                }
            }
            foreach ($byYear as $year => $n) {
                $nights[$year] = ($nights[$year] ?? 0) + $n;
            }
            $free = $out->addDay();   // a day to clean and change the linen

            $platform = $this->pick(['airbnb' => 60, 'direct' => 22, 'booking' => 18]);
            $nightly = (match (true) {
                in_array($in->month, [6, 7, 8], true) => 25500,
                $in->month === 12 => 24000,
                in_array($in->month, [4, 5, 9], true) => 23000,
                default => 21000,
            }) + mt_rand(-10, 10) * 100;
            $total = $stay * $nightly + 6500;
            $payout = match ($platform) {
                'airbnb' => (int) round($total * 0.85),
                'booking' => (int) round($total * 0.83),
                default => $total,
            };
            [$first, $last] = $this->person();
            $bookedAt = $in->subDays(mt_rand(10, 50))->setTime(mt_rand(9, 22), mt_rand(0, 59));
            $guests = mt_rand(2, 5);

            if ($platform === 'direct') {
                $this->enquiry($bookedAt->subDays(mt_rand(1, 3)), 'short_stay', $flat, null,
                    'Hello, is the flat free from '.$in->format('j F').' for '.$stay.' nights? There would be '.$guests.' of us.',
                    stay: ['in' => $in->toDateString(), 'out' => $out->toDateString(), 'guests' => $guests]);
            }

            $booking = Booking::query()->create([
                'property_id' => $flat->id, 'platform' => $platform, 'status' => 'confirmed',
                'guest_name' => match ($platform) {
                    'airbnb' => $first.' (Airbnb)',
                    'booking' => 'Booking.com guest',
                    default => $first.' '.$last,
                },
                'guests' => $guests, 'check_in' => $in->toDateString(), 'check_out' => $out->toDateString(),
                'total_amount' => $total, 'payout_amount' => $payout, 'cleaning_fee' => 6500, 'cleaned' => true,
                'created_at' => $bookedAt, 'updated_at' => $bookedAt, 'is_sample' => true,
            ]);

            $rows['payments'][] = ['booking_id' => $booking->id, 'amount' => $payout,
                'paid_on' => ($platform === 'direct' ? $bookedAt->addDays(2)->startOfDay() : $in->addDay())->toDateString(),
                'method' => $platform === 'direct' ? 'bank' : 'platform', 'reference' => $platform === 'direct' ? strtoupper($last).' STAY' : ($platform === 'booking' ? 'Booking.com payout' : 'Airbnb payout'),
                'is_sample' => true, 'created_at' => now(), 'updated_at' => now()];
            $rows['expenses'][] = ['property_id' => $flat->id, 'contact_id' => $cleaner?->id, 'category' => 'cleaning', 'description' => 'Changeover clean',
                'supplier' => $cleaner?->company ?? 'Cleaner', 'amount' => 6500, 'paid_on' => $out->toDateString(), 'is_sample' => true, 'created_at' => now(), 'updated_at' => now()];
            if ($platform !== 'direct') {
                $rows['expenses'][] = ['property_id' => $flat->id, 'contact_id' => null, 'category' => 'platform_fees', 'description' => ($platform === 'airbnb' ? 'Airbnb' : 'Booking.com').' fee for '.$in->format('j M').' stay',
                    'supplier' => $platform === 'airbnb' ? 'Airbnb' : 'Booking.com', 'amount' => $total - $payout, 'paid_on' => $in->addDay()->toDateString(), 'is_sample' => true, 'created_at' => now(), 'updated_at' => now()];
            }
        }

        foreach (array_chunk($rows['payments'], 200) as $chunk) {
            Payment::query()->insert($chunk);
        }
        foreach (array_chunk($rows['expenses'], 200) as $chunk) {
            Expense::query()->insert($chunk);
        }
    }

    // ---------------------------------------------------------------- repairs

    /** About three or four repairs and complaints a month, with the seasons: boilers and mould in winter, mice in autumn, wasps in summer. */
    private function repairs(): void
    {
        $templates = self::issueTemplates();
        $tenants = [
            'ravenscourt-flat' => ['room-2' => 'Priya', 'room-1' => 'Leo'],
            'park-flat' => ['room-1' => 'Jess', 'room-2' => 'Tom'],
            'junction-flat' => [null => 'A guest'],
            'hill-house' => [null => 'Sarah'],
            'surrey-hills-cottage' => [null => 'A guest'],
        ];
        $targets = (array) setting('response_targets');
        $expenses = [];

        for ($day = $this->start; $day->lt($this->today->subDays(21)); $day = $day->addDay()) {
            for ($k = $this->poisson(0.11); $k > 0; $k--) {
                $weights = [];
                foreach ($templates as $i => $t) {
                    $weights[$i] = $t['weight'] * ($t['season'][$day->month] ?? 1.0);
                }
                $t = $templates[$this->pick($weights)];
                $slug = $this->pick($t['homes']);
                $home = $this->homes[$slug];
                $roomSlug = $home->let_type === 'rooms' ? array_rand($tenants[$slug]) : null;
                $room = $roomSlug ? $home->rooms->firstWhere('slug', $roomSlug) : null;
                $priority = $t['priority'] === 'urgent' && $slug === 'hill-house' && $t['category'] === 'heating' ? 'emergency' : $t['priority'];

                $reported = $day->setTime($this->pick([7 => 2, 8 => 2, 12 => 1, 17 => 2, 18 => 3, 19 => 3, 20 => 3, 21 => 2, 22 => 1]), mt_rand(0, 59));
                $target = (int) ($targets[$priority] ?? 336);
                $late = $this->chance(0.08);
                $replyHours = $late ? $target * (1 + mt_rand(10, 80) / 100) : match ($priority) {
                    'emergency' => mt_rand(10, 180) / 60,
                    'urgent' => mt_rand(2, 30),
                    'routine' => mt_rand(4, 60),
                    default => mt_rand(12, 120),
                };
                $fixDays = $t['fix'][0] + mt_rand(0, 100) / 100 * ($t['fix'][1] - $t['fix'][0]);
                $acknowledged = $reported->addMinutes((int) round($replyHours * 60));
                $resolved = $reported->addMinutes((int) round($fixDays * 1440))->max($acknowledged->addHour());
                $contact = $t['trade'] ? ($this->trades[$t['trade']] ?? null) : null;
                $cost = $t['cost'] ? mt_rand($t['cost'][0], $t['cost'][1]) * 100 : null;

                $issue = Issue::query()->create([
                    'kind' => $t['kind'], 'property_id' => $home->id, 'room_id' => $room?->id, 'contact_id' => $contact?->id,
                    'category' => $t['category'], 'title' => $t['title'], 'description' => $t['text'],
                    'priority' => $priority, 'status' => $t['kind'] === 'complaint' ? 'closed' : 'resolved',
                    'source' => $this->pick(['tenant_link' => 45, 'text' => 40, 'phone' => 10, 'email' => 5]),
                    'reporter_name' => $tenants[$slug][$roomSlug ?? ''] ?? null, 'location' => $room?->name ?? $t['where'],
                    'hazard' => $t['hazard'], 'reported_at' => $reported, 'acknowledged_at' => $acknowledged,
                    'respond_by' => $reported->addHours($target), 'resolved_at' => $resolved,
                    'cost_final' => $cost, 'is_sample' => true, 'created_at' => $reported, 'updated_at' => $resolved,
                ]);
                $issue->updates()->create(['type' => 'status', 'body' => $t['kind'] === 'complaint' ? 'Talked it through with everyone in the flat. Closed.' : 'Fixed'.($contact ? ' by '.($contact->company ?: $contact->name) : '').'.', 'meta' => ['status' => $issue->status], 'created_at' => $resolved, 'updated_at' => $resolved]);

                if ($cost) {
                    $paid = $resolved->addDays(mt_rand(0, 10))->startOfDay();
                    $expenses[] = ['property_id' => $home->id, 'issue_id' => $issue->id, 'contact_id' => $contact?->id,
                        'category' => ($t['replace'] ?? false) ? 'replacements' : 'repairs', 'description' => $t['title'].': '.lcfirst($t['work']),
                        'supplier' => $contact ? ($contact->company ?: $contact->name) : 'Local shop', 'amount' => $cost,
                        'paid_on' => $paid->min($this->today)->toDateString(), 'is_sample' => true, 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }

        foreach (array_chunk($expenses, 200) as $chunk) {
            Expense::query()->insert($chunk);
        }
    }

    /** @return list<array<string, mixed>> */
    private static function issueTemplates(): array
    {
        $winter = [11 => 2.4, 12 => 2.8, 1 => 2.8, 2 => 2.2, 3 => 1.3, 6 => 0.4, 7 => 0.3, 8 => 0.3];
        $damp = [11 => 2.0, 12 => 2.4, 1 => 2.6, 2 => 2.2, 3 => 1.5, 6 => 0.3, 7 => 0.2, 8 => 0.2];
        $autumn = [9 => 1.8, 10 => 2.4, 11 => 2.0, 5 => 0.5, 6 => 0.4, 7 => 0.4];
        $summer = [1 => 0, 2 => 0, 3 => 0, 4 => 0.2, 5 => 1, 6 => 2, 7 => 3, 8 => 3, 9 => 1.5, 10 => 0, 11 => 0, 12 => 0];
        $windy = [10 => 1.6, 11 => 2, 12 => 2, 1 => 2, 2 => 1.8, 5 => 0.4, 6 => 0.3, 7 => 0.3, 8 => 0.3];
        $shared = ['junction-flat' => 20, 'park-flat' => 25, 'ravenscourt-flat' => 25, 'hill-house' => 20, 'surrey-hills-cottage' => 10];
        $flats = ['junction-flat' => 30, 'park-flat' => 35, 'ravenscourt-flat' => 35];
        $sharers = ['park-flat' => 50, 'ravenscourt-flat' => 50];   // complaints about housemates
        $houses = ['hill-house' => 70, 'surrey-hills-cottage' => 30];

        $r = fn (string $category, string $title, string $text, string $work, string $priority, ?string $trade, ?array $cost, array $fix, array $homes, float $weight = 1.0, array $season = [], bool $hazard = false, ?string $where = null, bool $replace = false) => compact('category', 'title', 'text', 'work', 'priority', 'trade', 'cost', 'fix', 'homes', 'weight', 'season', 'hazard', 'where', 'replace') + ['kind' => 'repair'];
        $c = fn (string $category, string $title, string $text, string $priority, float $weight = 1.0) => ['kind' => 'complaint', 'category' => $category, 'title' => $title, 'text' => $text, 'work' => '', 'priority' => $priority, 'trade' => null, 'cost' => null, 'fix' => [1, 9], 'homes' => $sharers, 'weight' => $weight, 'season' => [], 'hazard' => false, 'where' => 'Shared areas'];

        return [
            $r('plumbing', 'Kitchen tap dripping', 'The kitchen tap won\'t stop dripping, even when it\'s turned off hard.', 'New tap cartridge', 'routine', 'plumber', [70, 140], [2, 9], $shared, 1.2, [], false, 'Kitchen'),
            $r('plumbing', 'Toilet keeps running', 'The toilet keeps filling and running after it\'s flushed.', 'Replaced the fill valve', 'routine', 'plumber', [60, 120], [2, 8], $shared, 1.0, [], false, 'Bathroom'),
            $r('plumbing', 'Leak under the bathroom sink', 'There\'s water collecting under the bathroom sink. I\'ve put a bowl under it.', 'Resealed the waste pipe', 'urgent', 'plumber', [90, 180], [0.5, 3], $shared, 1.0, [], false, 'Bathroom'),
            $r('plumbing', 'Shower draining slowly', 'The shower drains really slowly and the water comes up over my feet.', 'Cleared the blocked trap', 'routine', 'plumber', [70, 130], [2, 10], $flats, 0.8, [], false, 'Bathroom'),
            $r('heating', 'No hot water', 'There\'s been no hot water since this morning. The boiler is showing an error code.', 'Replaced the diverter valve', 'urgent', 'gas', [95, 320], [0.3, 2], $shared, 1.4, $winter, false, 'Boiler cupboard'),
            $r('heating', 'Radiator not getting warm', 'The radiator in my room stays cold even when the heating is on.', 'Bled the radiators and balanced the system', 'routine', 'gas', [80, 160], [1, 7], $shared, 1.0, $winter),
            $r('heating', 'Boiler keeps losing pressure', 'The boiler pressure drops below 1 every couple of days and the heating stops.', 'Fixed a weeping pressure relief valve', 'urgent', 'gas', [120, 380], [1, 5], $shared, 0.8, $winter, false, 'Boiler cupboard'),
            $r('electrics', 'Lights tripping the fuse box', 'The lights keep tripping the switch in the fuse box when the kettle is on.', 'Found and replaced a faulty light fitting', 'urgent', 'electrician', [90, 220], [0.5, 4], $shared, 0.8, [], true, 'Fuse box'),
            $r('electrics', 'Socket not working', 'The double socket by my desk has stopped working.', 'Replaced the socket', 'routine', 'electrician', [70, 140], [2, 10], $flats, 0.8),
            $r('damp', 'Mould on the bedroom wall', 'Black mould keeps coming back on the wall behind the wardrobe and around the window.', 'Mould treatment, anti-mould paint and a new extractor fan', 'urgent', 'damp', [180, 650], [3, 14], $shared, 1.0, $damp, true),
            $r('damp', 'Wet windows every morning', 'The windows are soaking wet every morning and the window sills are going black.', 'Fitted trickle vents and advised on airing', 'routine', 'damp', [120, 300], [4, 16], $flats, 0.7, $damp, true),
            $r('appliances', 'Fridge not keeping food cold', 'The fridge freezer isn\'t keeping food cold. The light comes on but it\'s warm inside.', 'Replaced the fridge freezer', 'urgent', 'appliances', [280, 460], [1, 4], $shared, 0.6, [6 => 1.6, 7 => 1.8, 8 => 1.6], false, 'Kitchen', true),
            $r('appliances', 'Washing machine leaking', 'The washing machine leaks water across the kitchen floor on every wash.', 'New door seal and drain hose', 'routine', 'appliances', [80, 260], [2, 9], $shared, 0.9, [], false, 'Kitchen'),
            $r('appliances', 'Oven not heating up', 'The oven turns on but doesn\'t get hot.', 'New oven element', 'routine', 'appliances', [90, 240], [2, 8], $shared, 0.7, [], false, 'Kitchen'),
            $r('doors_windows', 'Front door lock sticking', 'The key is getting really hard to turn in the front door lock.', 'New lock barrel and keys cut for everyone', 'routine', 'locksmith', [70, 150], [1, 6], $shared, 0.7, [], false, 'Front door'),
            $r('doors_windows', 'Window won\'t shut properly', 'My bedroom window doesn\'t shut fully, so it\'s cold and draughty.', 'Adjusted the hinges and replaced the handle', 'routine', 'handyman', [60, 180], [3, 12], $shared, 0.7, $winter),
            $r('pests', 'Mice in the kitchen', 'We\'ve seen droppings in the kitchen cupboards and heard scratching at night.', 'Three visits, sealed gaps under the units', 'routine', 'pest', [120, 260], [5, 18], $flats, 0.8, $autumn, true, 'Kitchen'),
            $r('pests', 'Wasps\' nest by the back door', 'There\'s a wasps\' nest under the roof edge by the back door.', 'Nest treated', 'urgent', 'pest', [70, 110], [0.5, 3], $houses, 0.8, $summer, false, 'Garden'),
            $r('outside', 'Garden fence blown down', 'Part of the garden fence came down in the wind last night.', 'Two new fence panels and a post', 'low', 'handyman', [120, 380], [6, 25], ['hill-house' => 70, 'surrey-hills-cottage' => 30], 0.5, $windy, false, 'Garden'),
            $r('outside', 'Gutter overflowing', 'The gutter overflows down the front of the house when it rains hard.', 'Cleared and realigned the gutter', 'routine', 'handyman', [80, 190], [4, 18], $houses, 0.5, $windy, false, 'Outside'),
            $r('internet', 'Wi-Fi keeps dropping', 'The internet keeps cutting out in the evenings.', 'Provider replaced the router', 'routine', null, null, [2, 8], $flats, 0.8, [], false, 'Hallway'),
            $r('furniture', 'Broken desk chair', 'The desk chair in my room has a broken wheel base.', 'New desk chair', 'low', null, [40, 90], [3, 14], $flats, 0.5, [], false, null, true),
            $c('noise', 'Music late at night', 'Music from the room next door until 2am on work nights.', 'routine', 0.9),
            $c('cleanliness', 'Kitchen left dirty', 'Dishes are left in the sink for days. Could we have a cleaning rota?', 'low', 1.0),
            $c('sharers', 'Housemate using my fridge shelf', 'Someone keeps using my food shelf in the fridge.', 'low', 0.5),
            $c('safety', 'Front door left on the latch', 'The building\'s front door is often left on the latch at night.', 'routine', 0.4),
            $c('service', 'Slow reply about the boiler', 'It took three days to hear back about the hot water.', 'routine', 0.3),
        ];
    }

    // ---------------------------------------------------------------- bills

    /** Monthly bills before the three months the main sample data covers, plus service charges and adverts. */
    private function bills(): array
    {
        $rows = [];
        $add = function (string $slug, string $category, string $description, string $supplier, int $amount, CarbonImmutable $on) use (&$rows) {
            if ($on->lt($this->start) || $on->gt($this->today)) {
                return;
            }
            $rows[] = ['property_id' => $slug === 'shared' ? null : $this->homes[$slug]->id, 'issue_id' => null, 'contact_id' => null, 'category' => $category,
                'description' => $description, 'supplier' => $supplier, 'amount' => $amount, 'paid_on' => $on->toDateString(), 'is_sample' => true,
                'created_at' => now(), 'updated_at' => now()];
        };

        for ($m = 3; $m <= 13; $m++) {
            $month = $this->today->subMonthsNoOverflow($m)->startOfMonth();
            $on = $month->addDays(4);
            $energy = match (true) {
                in_array($month->month, [12, 1, 2], true) => 1.45,
                in_array($month->month, [11, 3], true) => 1.2,
                in_array($month->month, [6, 7, 8], true) => 0.7,
                default => 0.95,
            };
            $councilRise = $month->month >= 4 ? 1.0 : 0.95;

            // The shared flats' tenants pay their own bills; the owner pays the council tax.
            foreach (['park-flat' => [8400, 'Wandsworth Council'], 'ravenscourt-flat' => [11100, 'Hammersmith and Fulham Council']] as $slug => [$council, $by]) {
                $add($slug, 'council_tax', 'Council tax', $by, (int) round($council * $councilRise), $on);
                $add($slug, 'cleaning', 'Cleaner for the shared kitchen and bathroom', 'Sample Cleaning', 6000, $month->addDays(14));
            }
            // Junction Flat takes short stays, so the owner pays its council tax.
            $add('junction-flat', 'council_tax', 'Council tax', 'Wandsworth Council', (int) round(9600 * $councilRise), $on);
            $add('surrey-hills-cottage', 'utilities', 'Gas, electricity and water', 'Sample Energy', (int) round(11000 * $energy / 100) * 100, $on);
            $add('surrey-hills-cottage', 'utilities', 'Broadband and TV', 'Sample Broadband', 4200, $on);

            if (in_array($month->month, [1, 4, 7, 10], true)) {
                $add('junction-flat', 'service_charges', 'Service charge (quarter)', 'Wandsworth Council', 52000, $month->addDays(9));
                $add('park-flat', 'service_charges', 'Service charge (quarter)', 'Wandsworth Council', 46000, $month->addDays(9));
            }
        }

        // Junction Flat's own bills, every month (its guests' stays include them).
        for ($m = 0; $m <= 13; $m++) {
            $month = $this->today->subMonthsNoOverflow($m)->startOfMonth();
            $energy = match (true) {
                in_array($month->month, [12, 1, 2], true) => 1.45,
                in_array($month->month, [11, 3], true) => 1.2,
                in_array($month->month, [6, 7, 8], true) => 0.7,
                default => 0.95,
            };
            $add('junction-flat', 'utilities', 'Gas, electricity and water', 'Sample Energy', (int) round(13000 * $energy / 100) * 100, $month->addDays(6));
            $add('junction-flat', 'utilities', 'Broadband', 'Sample Broadband', 3500, $month->addDays(6));
        }

        foreach ($this->advertised as [$from, , $where]) {
            $add(explode('/', $where)[0], 'advertising', 'SpareRoom bold advert for '.str_replace(['ravenscourt-flat/', 'park-flat/', 'room-'], ['', '', 'Room '], $where), 'SpareRoom', 3900, $from);
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Expense::query()->insert($chunk);
        }

        return $rows;
    }

    // ---------------------------------------------------------------- visits

    /**
     * The website's visitors: only the people who said yes to statistics, as
     * the real site would record them. Busier on Sunday and Monday evenings,
     * mostly on phones, mostly from London, with growth over the year.
     */
    private function visits(): void
    {
        $catalogue = $this->catalogue();
        $pool = [];          // recent visitors who may come back: [code, profile, last day number]
        $events = [];
        $consents = [];
        $consentFrom = $this->today->subDays(90);
        $nowHour = (int) now()->format('G');
        $version = (string) config('analytics.policy_version');
        $dayNumber = 0;

        for ($day = $this->start; $day->lte($this->today); $day = $day->addDay(), $dayNumber++) {
            $open = $this->openRooms($day);
            $months = (int) $this->start->diffInMonths($day);
            $expected = 15 * (1 + 0.025 * $months) * self::season($day->month) * self::weekday($day->dayOfWeekIso) * ($open ? 1.22 : 1.0);
            if ($day->month === 12 && in_array($day->day, [24, 25, 26], true)) {
                $expected *= 0.5;
            }
            $count = max(0, (int) round($expected * (0.8 + mt_rand(0, 40) / 100)));
            $midnight = $day->getTimestamp();
            $weights = $day->isWeekend() ? self::HOURS_WEEKEND : self::HOURS_WEEKDAY;
            $isToday = $day->equalTo($this->today);
            $collectConsents = $day->gte($consentFrom);

            for ($i = 0; $i < $count; $i++) {
                $hour = $this->pick($weights);
                if ($isToday && $hour > $nowHour) {
                    continue;
                }
                $ts = $midnight + $hour * 3600 + mt_rand(0, 3599);

                // About one visit in five is someone coming back within a month.
                $returning = null;
                if ($pool !== [] && $this->chance(0.21)) {
                    $key = array_rand($pool);
                    if ($pool[$key][2] >= $dayNumber - 30) {
                        $returning = $key;
                    }
                }
                if ($returning !== null) {
                    [$visitor, $profile] = $pool[$returning];
                    $pool[$returning][2] = $dayNumber;
                } else {
                    $visitor = sprintf('%08x%08x%08x%08x', mt_rand(), mt_rand(), mt_rand(), mt_rand());
                    $profile = $this->profile();
                    $pool[] = [$visitor, $profile, $dayNumber];
                    if (count($pool) > 1500) {
                        array_shift($pool);
                    }
                }

                $visit = $this->visit($ts, $day->month, $visitor, $profile, $catalogue, $open);
                array_push($events, ...$visit);

                if ($returning === null && $collectConsents) {
                    $consents[] = ['consent_id' => (string) Str::uuid(), 'analytics' => true, 'action' => $this->chance(0.93) ? 'accept_all' : 'custom', 'policy_version' => $version,
                        'page' => $visit[0]['path'], 'is_sample' => true, 'created_at' => date('Y-m-d H:i:s', $ts)];
                    // Roughly a third say no (they are never counted, only their "no").
                    if ($this->chance(0.56)) {
                        $consents[] = ['consent_id' => (string) Str::uuid(), 'analytics' => false, 'action' => 'reject_optional', 'policy_version' => $version,
                            'page' => $visit[0]['path'], 'is_sample' => true, 'created_at' => date('Y-m-d H:i:s', $ts + mt_rand(60, 3000))];
                    }
                }

                if (count($events) >= 1000) {
                    AnalyticsEvent::query()->insert($events);
                    $events = [];
                }
            }
        }

        foreach (array_chunk($events, 1000) as $chunk) {
            AnalyticsEvent::query()->insert($chunk);
        }
        foreach (array_chunk($consents, 1000) as $chunk) {
            CookiePreference::query()->insert($chunk);
        }
    }

    private const HOURS_WEEKDAY = [0.6, 0.35, 0.2, 0.15, 0.15, 0.25, 0.6, 1.4, 2.2, 2.6, 2.7, 2.9, 3.6, 3.4, 2.8, 2.7, 2.9, 3.3, 3.9, 4.6, 5.0, 4.6, 3.2, 1.6];

    private const HOURS_WEEKEND = [0.9, 0.5, 0.3, 0.2, 0.15, 0.2, 0.35, 0.7, 1.4, 2.4, 3.2, 3.6, 3.7, 3.6, 3.4, 3.3, 3.3, 3.4, 3.6, 4.0, 4.3, 4.0, 2.9, 1.6];

    /**
     * One visit: a landing page that fits how they arrived, then a few more
     * pages, with time on each, photo gallery and map clicks, and sometimes
     * the enquiry form.
     *
     * @param  list<string>  $open  rooms advertised that day
     * @return list<array<string, mixed>>
     */
    private function visit(int $ts, int $month, string $visitor, array $profile, array $c, array $open): array
    {
        $session = sprintf('%08x%08x%08x%08x', mt_rand(), mt_rand(), mt_rand(), mt_rand());
        [$channel, $referrer, $utm] = $this->source($month, $profile['device'], $open);
        $page = $this->landing($month, $channel, $referrer, $c, $open);
        $pages = min(8, 1 + $this->geometric(0.43));
        $none = ['utm_source' => null, 'utm_medium' => null, 'utm_campaign' => null];

        $events = [];
        for ($n = 0; $n < $pages && $page; $n++) {
            $base = [
                'path' => $page['path'], 'route_name' => $page['route'],
                'property_id' => $page['property_id'], 'room_id' => $page['room_id'], 'area_id' => $page['area_id'],
                'visitor' => $visitor, 'session' => $session,
                'is_landing' => false, 'channel' => null, 'referrer' => null,
                'value' => null, 'is_sample' => true,
            ] + $none + $profile['fields'];

            $events[] = ['type' => 'page_view', 'occurred_at' => date('Y-m-d H:i:s', $ts), 'is_landing' => $n === 0, 'channel' => $n === 0 ? $channel : 'internal', 'referrer' => $n === 0 ? $referrer : null] + ($n === 0 ? $utm : []) + $base;

            $seconds = (int) min(1800, max(3, round($this->lognormal($page['dwell'], 0.75))));
            $click = fn (string $type, int $after = 4) => ['type' => $type, 'occurred_at' => date('Y-m-d H:i:s', $ts + mt_rand($after, max($after + 1, $seconds)))] + $base;
            if ($page['kind'] === 'room' || $page['kind'] === 'home') {
                if ($this->chance(0.38)) {
                    $events[] = $click('gallery');
                }
                if ($this->chance($page['kind'] === 'home' ? 0.19 : 0.08)) {
                    $events[] = $click('map');
                }
            } elseif ($page['kind'] === 'area' && $this->chance(0.3)) {
                $events[] = $click('map');
            } elseif ($page['route'] === 'enquiries.create' && $this->chance(0.62)) {
                $events[] = $click('enquiry_start', 5);
            }
            $events[] = ['type' => 'engagement', 'value' => $seconds, 'occurred_at' => date('Y-m-d H:i:s', $ts + $seconds)] + $base;

            $ts += $seconds + mt_rand(2, 25);
            $page = $this->next($page, $c, $open);
        }

        return $events;
    }

    /**
     * Every public page with what kind it is and how long people tend to stay.
     *
     * @return array<string, mixed>
     */
    private function catalogue(): array
    {
        $page = fn (string $route, array $params, string $kind, int $dwell, ?int $property = null, ?int $room = null, ?int $area = null) => [
            'path' => '/'.ltrim((string) parse_url(route($route, $params, false), PHP_URL_PATH), '/'),
            'route' => $route, 'kind' => $kind, 'dwell' => $dwell,
            'property_id' => $property, 'room_id' => $room, 'area_id' => $area,
            'home' => null,
        ];

        $c = [
            'home' => $page('home', [], 'page', 28),
            'homes' => $page('properties.index', [], 'page', 24),
            'stays' => $page('short-stays', [], 'page', 26),
            'london' => $page('london', [], 'page', 35),
            'surrey' => $page('surrey', [], 'page', 35),
            'enquire' => $page('enquiries.create', [], 'page', 70),
            'thanks' => $page('enquiries.thanks', [], 'page', 12),
            'tenants' => $page('tenants.help', [], 'page', 50),
            'about' => $page('about', [], 'page', 32),
            'landlords' => $page('landlords', [], 'page', 64),
            'properties' => [],
            'rooms' => [],
            'areas' => [],
            'enquireFor' => [],
        ];

        foreach ($this->homes as $slug => $home) {
            $c['properties'][$slug] = ['home' => $slug, 'rooms' => $home->let_type === 'rooms'] + $page('properties.show', [$home], 'home', 55, $home->id);
            $c['enquireFor'][$slug] = ['home' => $slug] + $page('enquiries.create', [], 'page', 70, $home->id);
            foreach ($home->let_type === 'rooms' ? $home->rooms : [] as $room) {
                $c['rooms'][$slug.'/'.$room->slug] = ['home' => $slug] + $page('rooms.show', [$home, $room], 'room', 48, $home->id, $room->id);
                $c['enquireFor'][$slug.'/'.$room->slug] = ['home' => $slug] + $page('enquiries.create', [], 'page', 70, $home->id, $room->id);
            }
        }
        foreach (Area::query()->where('is_published', true)->get() as $area) {
            $c['areas'][$area->slug] = $page('areas.show', [$area], 'area', 62, null, null, $area->id);
        }

        return $c;
    }

    /** @param list<string> $open */
    private function landing(int $month, string $channel, ?string $referrer, array $c, array $open): array
    {
        $stayBoost = in_array($month, [4, 5, 6, 7, 8], true) ? 1.6 : ($month === 12 ? 1.3 : 0.8);

        if ($referrer === 'airbnb.co.uk') {
            return $c['properties'][$this->pick(['surrey-hills-cottage' => 55, 'junction-flat' => 45])];
        }
        if ($referrer === 'tripadvisor.co.uk') {
            return $c['properties']['surrey-hills-cottage'];
        }
        if ($channel === 'listing' || $channel === 'campaign') {
            if ($open !== [] && $this->chance(0.75)) {
                return $c['rooms'][$open[array_rand($open)]];
            }

            return $c['properties'][$this->pick(['park-flat' => 35, 'ravenscourt-flat' => 30, 'junction-flat' => 25, 'hill-house' => 10])];
        }

        $choice = $this->pick(match ($channel) {
            'search' => ['home' => 26, 'property' => 34, 'area' => 14, 'region' => 9, 'stays' => 6 * $stayBoost, 'room' => 6, 'tenants' => 3],
            'direct' => ['home' => 52, 'homes' => 10, 'property' => 18, 'room' => 6, 'enquire' => 4, 'tenants' => 10],
            'social' => ['home' => 30, 'property' => 34, 'room' => 22, 'area' => 10, 'stays' => 4],
            'email' => ['enquire' => 28, 'property' => 46, 'home' => 26],
            default => ['home' => 55, 'property' => 35, 'area' => 10],
        });
        $roomBoost = $open && str_starts_with($open[0], 'ravenscourt') ? 1.6 : 1.0;

        return match ($choice) {
            'property' => $c['properties'][$this->pick(['junction-flat' => 26 * $stayBoost, 'park-flat' => 20, 'ravenscourt-flat' => 18 * $roomBoost, 'hill-house' => 14, 'surrey-hills-cottage' => 22 * $stayBoost])],
            'room' => $c['rooms'][$this->roomChoice($c, $open)],
            'area' => $c['areas'] ? $c['areas'][array_rand($c['areas'])] : $c['home'],
            'region' => $this->chance(0.68) ? $c['london'] : $c['surrey'],
            default => $c[$choice],
        };
    }

    /**
     * Where people go next from a page, or null when they leave.
     *
     * @param  list<string>  $open
     */
    private function next(array $page, array $c, array $open): ?array
    {
        $home = $page['home'];
        $listing = $page['kind'] === 'room' ? $home.'/'.substr($page['path'], strrpos($page['path'], '/') + 1) : $home;

        $choice = match (true) {
            $page['route'] === 'home' => $this->pick(['homes' => 38, 'property' => 34, 'region' => 9, 'stays' => 7, 'about' => 7, 'tenants' => 5, 'landlords' => 3]),
            $page['route'] === 'properties.index' => $this->pick(['property' => 82, 'stays' => 8, 'home' => 10]),
            $page['route'] === 'short-stays' => $this->pick(['cottage' => 50, 'flat' => 38, 'home' => 12]),
            $page['route'] === 'london' || $page['route'] === 'surrey' => $this->pick(['area' => 50, 'property' => 40, 'homes' => 10]),
            $page['kind'] === 'area' => $this->pick(['property' => 55, 'region' => 20, 'homes' => 25]),
            $page['kind'] === 'home' && ($page['rooms'] ?? false) => $this->pick(['room' => 56, 'enquire' => 12, 'area' => 10, 'homes' => 22]),
            $page['kind'] === 'home' => $this->pick(['enquire' => 24, 'area' => 18, 'homes' => 30, 'stays' => 8, 'home' => 20]),
            $page['kind'] === 'room' => $this->pick(['enquire' => 26, 'sibling' => 30, 'parent' => 24, 'homes' => 20]),
            $page['route'] === 'enquiries.create' => $this->pick(['thanks' => 34, 'back' => 66]),
            default => $this->pick(['home' => 50, 'homes' => 50]),
        };

        return match ($choice) {
            'property' => $c['properties'][$this->pick(['junction-flat' => 26, 'park-flat' => 21, 'ravenscourt-flat' => 18, 'hill-house' => 14, 'surrey-hills-cottage' => 21])],
            'cottage' => $c['properties']['surrey-hills-cottage'],
            'flat' => $c['properties']['junction-flat'],
            'room', 'sibling' => $home ? $c['rooms'][$this->roomChoice($c, $open, $home)] : $c['homes'],
            'parent' => $home ? $c['properties'][$home] : $c['homes'],
            'enquire' => $c['enquireFor'][$listing] ?? $c['enquire'],
            'area' => $c['areas'] ? $c['areas'][array_rand($c['areas'])] : $c['london'],
            'region' => $this->chance(0.65) ? $c['london'] : $c['surrey'],
            'back' => $home ? $c['properties'][$home] : $c['homes'],
            default => $c[$choice] ?? $c['home'],
        };
    }

    /**
     * A room page, three times as likely when the room is being advertised.
     *
     * @param  list<string>  $open
     */
    private function roomChoice(array $c, array $open, ?string $inHome = null): string
    {
        $weights = [];
        foreach (array_keys($c['rooms']) as $key) {
            if ($inHome && ! str_starts_with($key, $inHome.'/')) {
                continue;
            }
            $weights[$key] = in_array($key, $open, true) ? 30 : 10;
        }

        return $weights ? $this->pick($weights) : array_key_first($c['rooms']);
    }

    /** @return list<string> rooms being advertised on that day */
    private function openRooms(CarbonImmutable $day): array
    {
        $open = [];
        foreach ($this->advertised as [$from, $to, $where]) {
            if ($day->betweenIncluded($from, $to)) {
                $open[] = $where;
            }
        }

        return array_values(array_unique($open));
    }

    /**
     * @param  list<string>  $open
     * @return array{0: string, 1: ?string, 2: array<string, ?string>} channel, referring website, campaign tags
     */
    private function source(int $month, string $device, array $open): array
    {
        $advertising = $open !== [];
        $channel = $this->pick([
            'search' => 33, 'direct' => 22, 'listing' => $advertising ? 30 : 15,
            'social' => $device === 'mobile' ? 19 : 10, 'referral' => 6, 'email' => 3, 'campaign' => $advertising ? 3 : 1,
        ]);
        $utm = ['utm_source' => null, 'utm_medium' => null, 'utm_campaign' => null];

        $referrer = match ($channel) {
            'search' => $this->pick(['google.com' => 86, 'bing.com' => 9, 'duckduckgo.com' => 5]),
            'listing' => $this->pick(['spareroom.co.uk' => $advertising ? 70 : 40, 'openrent.co.uk' => 12, 'rightmove.co.uk' => 6, 'airbnb.co.uk' => in_array($month, [4, 5, 6, 7, 8, 12], true) ? 30 : 15]),
            'social' => $this->pick(['facebook.com' => 40, 'instagram.com' => 28, 'reddit.com' => 12, 'nextdoor.co.uk' => 12, 'linkedin.com' => 8]),
            'referral' => $this->pick(['linktr.ee' => 40, 'maps.apple.com' => 30, 'tripadvisor.co.uk' => 30]),
            'email' => $this->pick(['mail.google.com' => 60, 'outlook.live.com' => 40]),
            default => null,
        };
        if ($channel === 'campaign') {
            $utm = ['utm_source' => 'leaflet', 'utm_medium' => 'qr', 'utm_campaign' => 'room-advert'];
            $referrer = 'leaflet';
        }

        return [$channel, $referrer, $utm];
    }

    /** A made-up visitor: device, system, browser and roughly where they are. */
    private function profile(): array
    {
        $device = $this->pick(['mobile' => 67, 'desktop' => 27, 'tablet' => 6]);
        $os = match ($device) {
            'mobile' => $this->pick(['iOS' => 56, 'Android' => 44]),
            'tablet' => $this->pick(['iPadOS' => 74, 'Android' => 26]),
            default => $this->pick(['Windows' => 58, 'macOS' => 36, 'Linux' => 3, 'ChromeOS' => 3]),
        };
        $browser = match ($os) {
            'iOS' => $this->pick(['Safari' => 86, 'Chrome' => 12, 'Edge' => 2]),
            'iPadOS' => $this->pick(['Safari' => 90, 'Chrome' => 10]),
            'Android' => $this->pick(['Chrome' => 78, 'Samsung Internet' => 19, 'Firefox' => 3]),
            'Windows' => $this->pick(['Chrome' => 64, 'Edge' => 31, 'Firefox' => 5]),
            'macOS' => $this->pick(['Safari' => 55, 'Chrome' => 40, 'Firefox' => 5]),
            'Linux' => $this->pick(['Firefox' => 60, 'Chrome' => 40]),
            default => 'Chrome',
        };
        [$country, $region, $city, $lat, $lng] = self::places()[$this->pick(array_map(fn ($p) => $p[5], self::places()))];

        return ['device' => $device, 'fields' => compact('device', 'os', 'browser', 'country', 'region', 'city', 'lat', 'lng')];
    }

    /** Country, region, town, latitude and longitude (to about 10 km), and how common. */
    private static function places(): array
    {
        return [
            ['GB', 'England', 'London', 51.5, -0.1, 4600], ['GB', 'England', 'Croydon', 51.4, -0.1, 160], ['GB', 'England', 'Guildford', 51.2, -0.6, 210],
            ['GB', 'England', 'Woking', 51.3, -0.6, 120], ['GB', 'England', 'Reading', 51.5, -1.0, 170], ['GB', 'England', 'Manchester', 53.5, -2.2, 330],
            ['GB', 'England', 'Birmingham', 52.5, -1.9, 300], ['GB', 'England', 'Bristol', 51.5, -2.6, 240], ['GB', 'England', 'Brighton', 50.8, -0.1, 190],
            ['GB', 'England', 'Leeds', 53.8, -1.5, 170], ['GB', 'England', 'Cambridge', 52.2, 0.1, 110], ['GB', 'England', 'Oxford', 51.8, -1.3, 110],
            ['GB', 'England', 'Nottingham', 53.0, -1.2, 100], ['GB', 'England', 'Southampton', 50.9, -1.4, 100], ['GB', 'England', 'Sheffield', 53.4, -1.5, 90],
            ['GB', 'Scotland', 'Edinburgh', 56.0, -3.2, 160], ['GB', 'Scotland', 'Glasgow', 55.9, -4.3, 110], ['GB', 'Wales', 'Cardiff', 51.5, -3.2, 100],
            ['IN', 'Maharashtra', 'Mumbai', 19.1, 72.9, 130], ['IN', 'Delhi', 'New Delhi', 28.6, 77.2, 110], ['IN', 'Karnataka', 'Bengaluru', 13.0, 77.6, 90], ['IN', 'Gujarat', 'Ahmedabad', 23.0, 72.6, 60],
            ['IE', 'Leinster', 'Dublin', 53.3, -6.3, 110], ['US', 'New York', 'New York', 40.7, -74.0, 90], ['US', 'California', 'San Francisco', 37.8, -122.4, 40],
            ['US', 'Illinois', 'Chicago', 41.9, -87.6, 30], ['FR', 'Île-de-France', 'Paris', 48.9, 2.3, 75], ['DE', 'Land Berlin', 'Berlin', 52.5, 13.4, 60],
            ['ES', 'Madrid', 'Madrid', 40.4, -3.7, 60], ['IT', 'Lombardy', 'Milan', 45.5, 9.2, 60], ['PL', 'Mazovia', 'Warsaw', 52.2, 21.0, 45],
            ['PT', 'Lisbon', 'Lisbon', 38.7, -9.1, 35], ['AU', 'New South Wales', 'Sydney', -33.9, 151.2, 45], ['NG', 'Lagos', 'Lagos', 6.5, 3.4, 35],
            ['CA', 'Ontario', 'Toronto', 43.7, -79.4, 35], ['AE', 'Dubai', 'Dubai', 25.2, 55.3, 30],
        ];
    }

    /** London's rooms market: busy August and September, a January bump, quiet before Christmas. */
    private static function season(int $month): float
    {
        return [1 => 1.10, 2 => 0.95, 3 => 0.95, 4 => 0.95, 5 => 1.0, 6 => 1.08, 7 => 1.18, 8 => 1.32, 9 => 1.28, 10 => 1.05, 11 => 0.92, 12 => 0.72][$month];
    }

    /** Sunday evening is when people look for rooms; Friday night isn't. */
    private static function weekday(int $day): float
    {
        return [1 => 1.06, 2 => 1.04, 3 => 1.0, 4 => 0.98, 5 => 0.86, 6 => 0.92, 7 => 1.12][$day];
    }

    // ---------------------------------------------------------------- helpers

    /** Extra tradespeople for the jobs the main sample doesn't cover; the rest are reused. */
    private function contacts(): array
    {
        foreach ([
            'pest' => ['name' => 'Dev Chauhan', 'company' => 'Clear Pest Control', 'phone' => '07700 900671', 'email' => 'dev@example.com'],
            'handyman' => ['name' => 'Gary Doyle', 'company' => 'Doyle Property Repairs', 'phone' => '07700 900672', 'email' => 'gary@example.com', 'notes' => 'Fences, gutters, doors and flat-pack.'],
        ] as $trade => $row) {
            if (! Contact::query()->where('is_sample', true)->where('trade', $trade)->exists()) {
                Contact::query()->create($row + ['kind' => 'contractor', 'trade' => $trade, 'is_sample' => true]);
            }
        }

        // One contact per trade. Of the two cleaners, the cottage's (added first) is "cleaner"; Junction Flat's is found by name.
        return Contact::query()->where('is_sample', true)->whereNotNull('trade')->orderByDesc('id')->get()->keyBy('trade')->all();
    }

    /** A made-up name: [first, last]. */
    private function person(): array
    {
        $first = ['Aisha', 'Ben', 'Callum', 'Daniel', 'Ella', 'Fatima', 'George', 'Hannah', 'Imran', 'Jack', 'Katie', 'Liam', 'Maya', 'Noah', 'Olivia', 'Priyanka', 'Rosie', 'Sam', 'Tara', 'Usman', 'Valentina', 'Will', 'Xin', 'Yusuf', 'Zara', 'Arjun', 'Bethany', 'Divya', 'Ethan', 'Freya', 'Gabriel', 'Harriet', 'Isla', 'Jamal', 'Kofi', 'Lucia', 'Matteo', 'Niamh', 'Oscar', 'Pooja', 'Rhys', 'Sofia', 'Tomasz', 'Uma', 'Vikram', 'Wiktoria', 'Yara', 'Zain', 'Amara', 'Felix'];
        $last = ['Ahmed', 'Brown', 'Chen', 'Davies', 'Evans', 'Fernandes', 'Green', 'Hughes', 'Iqbal', 'Jones', 'Kaur', 'Lewis', 'Murphy', 'Nowak', 'O\'Brien', 'Patel', 'Quinn', 'Rossi', 'Singh', 'Taylor', 'Vasquez', 'Walsh', 'Young', 'Zhang', 'Okafor', 'Mensah', 'Kowalski', 'Rahman', 'Fraser', 'Mehta'];
        $this->people++;

        return [$first[mt_rand(0, count($first) - 1)], $last[mt_rand(0, count($last) - 1)]];
    }

    /** @param array<int|string, int|float> $weights */
    private function pick(array $weights): int|string
    {
        $total = array_sum($weights);
        $roll = mt_rand() / mt_getrandmax() * $total;
        foreach ($weights as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }

    private function chance(float $p): bool
    {
        return mt_rand() / mt_getrandmax() < $p;
    }

    private function poisson(float $lambda): int
    {
        $l = exp(-$lambda);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= mt_rand() / mt_getrandmax();
        } while ($p > $l);

        return $k - 1;
    }

    private function geometric(float $p): int
    {
        $n = 0;
        while ($this->chance(1 - $p) && $n < 12) {
            $n++;
        }

        return $n;
    }

    private function lognormal(float $median, float $sigma): float
    {
        $u = max(1e-9, mt_rand() / mt_getrandmax());
        $v = mt_rand() / mt_getrandmax();
        $z = sqrt(-2 * log($u)) * cos(2 * M_PI * $v);

        return exp(log($median) + $sigma * $z);
    }
}
