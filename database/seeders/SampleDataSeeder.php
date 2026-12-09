<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Booking;
use App\Models\ComplianceItem;
use App\Models\Contact;
use App\Models\Enquiry;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Task;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Viewing;
use App\Services\MessageSummariser;
use App\Services\Reminders;
use App\Services\RentLedger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Made-up tenants, messages, repairs, bookings and money, so the admin can be
 * tried out before the real details go in. Every row is marked is_sample and
 * Admin > Settings can remove them all in one go. Dates are relative to today,
 * so the dashboard always has something happening.
 *
 * Phone numbers are from Ofcom's ranges kept for drama (07700 900xxx,
 * 020 7946 0xxx) and email addresses use example.com, so none are real.
 */
class SampleDataSeeder extends Seeder
{
    private CarbonImmutable $today;

    private ?int $userId;

    /** The starter homes the sample tenants, stays and repairs belong to. */
    public const HOMES = ['junction-flat', 'park-flat', 'hill-house', 'surrey-hills-cottage', 'ravenscourt-flat'];

    /** Every starter home it needs is still there (none deleted in the admin). */
    public static function ready(): bool
    {
        return Property::query()->whereIn('slug', self::HOMES)->count() === count(self::HOMES);
    }

    public function run(): void
    {
        if (Tenant::query()->where('is_sample', true)->exists()) {
            return;
        }

        $homes = Property::query()->whereIn('slug', self::HOMES)->with('rooms')->get()->keyBy('slug');
        if ($homes->count() < count(self::HOMES)) {
            $this->command?->warn('Sample data needs the starter homes: run the ContentSeeder first.');

            return;
        }

        $this->today = CarbonImmutable::today();
        $this->userId = User::query()->orderBy('id')->value('id');

        DB::transaction(function () use ($homes) {
            $contacts = $this->contacts();
            $tenancies = $this->tenancies($homes);
            $this->rent($tenancies);
            $this->messagesAndIssues($homes, $tenancies, $contacts);
            $this->compliance($homes, $contacts);
            $bookings = [...$this->bookings($homes['surrey-hills-cottage'], self::COTTAGE_STAYS), ...$this->bookings($homes['junction-flat'], self::FLAT_STAYS)];
            $this->expenses($homes, $contacts, $bookings);
            $this->enquiries($homes);
            $this->tasks($tenancies);

            Activity::query()->create(['action' => 'sample_added', 'description' => 'Sample tenants, messages and repairs added to try things out']);
        });

        app(Reminders::class)->sync();

        // A year of made-up history for the Statistics page.
        $demo = new AnalyticsDemoSeeder;
        if ($this->command) {
            $demo->setCommand($this->command);
        }
        $demo->run();
    }

    /** @return array<string, Contact> */
    private function contacts(): array
    {
        $rows = [
            'gas' => ['kind' => 'contractor', 'trade' => 'gas', 'name' => 'Kiran Mistry', 'company' => 'Mistry Heating and Gas', 'phone' => '07700 900123', 'email' => 'kiran@example.com', 'notes' => 'Does the gas safety checks and boiler services for the London homes.', 'is_favourite' => true],
            'plumber' => ['kind' => 'contractor', 'trade' => 'plumber', 'name' => 'Alan Brooks', 'company' => 'Brooks Plumbing', 'phone' => '07700 900456', 'email' => 'alan@example.com', 'notes' => 'Quick to come out. Has a key safe code for Junction Flat.', 'is_favourite' => true],
            'electrician' => ['kind' => 'contractor', 'trade' => 'electrician', 'name' => 'Sam Osei', 'company' => 'Osei Electrical', 'phone' => '07700 900789', 'email' => 'sam@example.com', 'notes' => 'Did the last electrical safety reports (EICR).'],
            'damp' => ['kind' => 'contractor', 'trade' => 'damp', 'name' => 'Rob Hale', 'company' => 'Hale Damp and Mould', 'phone' => '07700 900234', 'email' => 'rob@example.com'],
            'appliances' => ['kind' => 'contractor', 'trade' => 'appliances', 'name' => 'Nadia Karim', 'company' => 'QuickFix Appliances', 'phone' => '07700 900567', 'email' => 'nadia@example.com'],
            'locksmith' => ['kind' => 'contractor', 'trade' => 'locksmith', 'name' => 'Junction Locksmiths', 'phone' => '020 7946 0123', 'notes' => 'Open 24 hours.'],
            'cleaner' => ['kind' => 'contractor', 'trade' => 'cleaner', 'name' => 'Maria Santos', 'company' => 'Hillside Cleaning', 'phone' => '07700 900890', 'email' => 'maria@example.com', 'notes' => 'Cleans the Surrey cottage between stays. £55 a clean.', 'is_favourite' => true],
            'flat_cleaner' => ['kind' => 'contractor', 'trade' => 'cleaner', 'name' => 'Ana Costa', 'company' => 'Clean Sweep SW11', 'phone' => '07700 900891', 'email' => 'ana@example.com', 'notes' => 'Cleans Junction Flat between short stays and changes the linen. £65 a clean.', 'is_favourite' => true],
            'council' => ['kind' => 'council', 'name' => 'HMO licensing (Wandsworth)', 'company' => 'Regulatory Services Partnership', 'website' => 'https://www.regulatoryservices.london/check-if-you-need-property-licence', 'notes' => 'Licences for shared houses in Wandsworth. Use the licence checker on their website.'],
            'freeholder' => ['kind' => 'freeholder', 'name' => 'Leaseholder services', 'company' => 'Wandsworth Council', 'website' => 'https://www.wandsworth.gov.uk', 'notes' => 'The freeholder for both ex-council flats. Ask them before any change of use (sharing, short stays, pets).'],
        ];

        return collect($rows)->map(fn ($row) => Contact::query()->create($row + ['is_sample' => true]))->all();
    }

    /** @return array<string, Tenancy> */
    private function tenancies($homes): array
    {
        $ravenscourt = $homes['ravenscourt-flat'];
        $park = $homes['park-flat'];
        $room = fn (Property $p, string $slug) => $p->rooms->firstWhere('slug', $slug)?->id;
        $noticeOn = $this->today->subDays(2);

        $people = [
            'priya' => [
                ['first_name' => 'Priya', 'last_name' => 'Sharma', 'phone' => '07700 900301', 'email' => 'priya@example.com', 'emergency_name' => 'Anil Sharma (dad)', 'emergency_phone' => '07700 900302', 'right_to_rent_checked_on' => '2025-02-20'],
                ['property_id' => $ravenscourt->id, 'room_id' => $room($ravenscourt, 'room-2'), 'starts_on' => '2025-03-01', 'rent_amount' => 95000, 'rent_due_day' => 1, 'deposit_amount' => 109600, 'deposit_received_on' => '2025-02-22', 'deposit_scheme' => 'dps', 'deposit_reference' => 'DPS-SAMPLE-1042', 'deposit_protected_on' => '2025-03-05', 'prescribed_info_served_on' => '2025-03-05', 'info_sheet_served_on' => '2026-05-20', 'gas_cert_served_on' => '2025-03-01', 'eicr_served_on' => '2025-03-01'],
            ],
            'jess' => [
                ['first_name' => 'Jess', 'last_name' => 'Fenwick', 'phone' => '07700 900321', 'email' => 'jess@example.com', 'emergency_name' => 'Claire Fenwick (sister)', 'emergency_phone' => '07700 900322', 'right_to_rent_checked_on' => '2025-05-20', 'right_to_rent_expires_on' => $this->today->addDays(45)->toDateString(), 'notes' => 'Visa runs out soon: check her right to rent again before it ends.'],
                ['property_id' => $park->id, 'room_id' => $room($park, 'room-1'), 'starts_on' => '2025-06-01', 'rent_amount' => 80000, 'rent_due_day' => 1, 'deposit_amount' => 90000, 'deposit_received_on' => '2025-05-25', 'deposit_scheme' => 'mydeposits', 'deposit_reference' => 'MYD-SAMPLE-0571', 'deposit_protected_on' => '2025-06-10', 'prescribed_info_served_on' => '2025-06-10', 'info_sheet_served_on' => '2026-05-28', 'gas_cert_served_on' => '2025-06-01', 'eicr_served_on' => '2025-06-01'],
            ],
            'tom' => [
                ['first_name' => 'Tom', 'last_name' => 'Ashworth', 'phone' => '07700 900331', 'email' => 'tom@example.com', 'right_to_rent_checked_on' => '2024-01-25'],
                ['property_id' => $park->id, 'room_id' => $room($park, 'room-2'), 'starts_on' => '2024-02-01', 'rent_amount' => 80000, 'rent_due_day' => 1, 'deposit_amount' => 90000, 'deposit_received_on' => '2024-01-26', 'deposit_scheme' => 'dps', 'deposit_reference' => 'DPS-SAMPLE-0917', 'deposit_protected_on' => '2024-02-08', 'prescribed_info_served_on' => '2024-02-08', 'info_sheet_served_on' => '2026-05-15', 'gas_cert_served_on' => '2024-02-01', 'eicr_served_on' => '2024-02-01', 'status' => 'ending', 'notice_received_on' => $noticeOn->toDateString(), 'ends_on' => $noticeOn->addMonths(2)->endOfMonth()->toDateString()],
            ],
            'sarah' => [
                ['first_name' => 'Sarah', 'last_name' => 'Mitchell', 'phone' => '07700 900341', 'email' => 'sarah@example.com', 'emergency_name' => 'Owen Mitchell (husband)', 'emergency_phone' => '07700 900342', 'right_to_rent_checked_on' => '2023-07-20', 'notes' => 'Lives with her husband Owen, their daughter (6) and a baby.'],
                ['property_id' => $homes['hill-house']->id, 'other_tenants' => 'Owen Mitchell', 'starts_on' => '2023-08-01', 'rent_amount' => 275000, 'rent_due_day' => 1, 'bills_included' => false, 'deposit_amount' => 317300, 'deposit_received_on' => '2023-07-25', 'deposit_scheme' => 'dps', 'deposit_reference' => 'DPS-SAMPLE-0388', 'deposit_protected_on' => '2023-08-15', 'prescribed_info_served_on' => '2023-08-15', 'info_sheet_served_on' => '2026-05-29', 'gas_cert_served_on' => '2023-08-01', 'eicr_served_on' => '2023-08-01', 'epc_served_on' => '2023-08-01'],
            ],
        ];

        $tenancies = [];
        foreach ($people as $key => [$person, $tenancy]) {
            $tenant = Tenant::query()->create($person + ['is_sample' => true]);
            $tenancies[$key] = Tenancy::query()->create($tenancy + ['tenant_id' => $tenant->id, 'status' => 'active', 'bills_included' => false, 'is_sample' => true]);
            $tenancies[$key]->issuePortalToken();
        }

        return $tenancies;
    }

    /** Rent charges for every period so far, all paid on time, except Sarah's latest (half paid). */
    private function rent(array $tenancies): void
    {
        $ledger = app(RentLedger::class);
        $lastFriday = $this->today->isFriday() ? $this->today->subWeek() : $this->today->previous(CarbonImmutable::FRIDAY);

        foreach ($tenancies as $key => $tenancy) {
            $ledger->generate($tenancy);
            $due = $tenancy->charges()->where('due_on', '<=', $this->today->toDateString())->get();

            foreach ($due as $i => $charge) {
                $latest = $i === $due->count() - 1;

                if ($key === 'sarah' && $latest) {
                    Payment::query()->create(['tenancy_id' => $tenancy->id, 'amount' => 100000, 'paid_on' => $lastFriday->max($charge->due_on), 'method' => 'bank', 'reference' => 'MITCHELL RENT', 'note' => 'Part payment. Sarah says the rest will come on the 15th.', 'recorded_by' => $this->userId, 'is_sample' => true]);

                    continue;
                }

                Payment::query()->create([
                    'tenancy_id' => $tenancy->id,
                    'amount' => $charge->amount,
                    'paid_on' => $charge->due_on->addDays($i % 3 === 0 ? 0 : 1)->min($this->today),
                    'method' => 'standing_order',
                    'reference' => strtoupper($tenancy->tenant->last_name).' RENT',
                    'recorded_by' => $this->userId,
                    'is_sample' => true,
                ]);
            }
        }
    }

    private function messagesAndIssues($homes, array $tenancies, array $contacts): void
    {
        $summariser = app(MessageSummariser::class);
        $at = fn (int $daysAgo, string $time) => $this->today->subDays($daysAgo)->setTimeFromTimeString($time);

        $message = function (string $key, string $channel, CarbonImmutable $when, string $body, string $status = 'new', ?Issue $issue = null) use ($tenancies, $summariser) {
            $tenancy = $tenancies[$key];
            $message = new Message([
                'channel' => $channel,
                'tenant_id' => $tenancy->tenant_id,
                'property_id' => $tenancy->property_id,
                'issue_id' => $issue?->id,
                'from_name' => $tenancy->tenant->fullName(),
                'from_contact' => $tenancy->tenant->phone,
                'body' => $body,
                'status' => $status,
                'received_at' => $when,
                'is_sample' => true,
            ]);
            $summariser->apply($message)->save();

            return $message;
        };

        $issue = function (string $key, array $data, array $updates = []) use ($tenancies, $summariser) {
            $tenancy = $tenancies[$key];
            $issue = new Issue($data + [
                'kind' => 'repair',
                'property_id' => $tenancy->property_id,
                'room_id' => $tenancy->room_id,
                'tenancy_id' => $tenancy->id,
                'reporter_name' => $tenancy->tenant->fullName(),
                'reporter_phone' => $tenancy->tenant->phone,
                'is_sample' => true,
            ]);
            $summariser->applyToIssue($issue)->save();

            foreach ($updates as [$when, $type, $body, $visible, $meta]) {
                $issue->updates()->create(['user_id' => $this->userId, 'type' => $type, 'body' => $body, 'visible_to_tenant' => $visible, 'meta' => $meta, 'created_at' => $when, 'updated_at' => $when]);
            }

            return $issue;
        };

        // 1. The leak, 25 days ago: sorted.
        $leakAt = $at(25, '23:10');
        $leakText = "Mohit water is pouring through the bathroom ceiling from the flat above!! It's dripping onto the light. What should I do? Please call me";
        $leak = $issue('tom', [
            'category' => 'plumbing', 'title' => 'Water coming through the bathroom ceiling', 'description' => $leakText,
            'priority' => 'emergency', 'status' => 'resolved', 'source' => 'text', 'location' => 'Bathroom', 'room_id' => null,
            'contact_id' => $contacts['plumber']->id, 'reported_at' => $leakAt, 'acknowledged_at' => $leakAt->addMinutes(9),
            'scheduled_for' => $leakAt->addHours(11), 'resolved_at' => $leakAt->addHours(13), 'cost_final' => 18000,
        ], [
            [$leakAt->addMinutes(9), 'reply', 'Called Tom. Told him to switch the bathroom light off at the fuse box and put a bucket down. Knocked on the neighbour\'s door upstairs.', true, null],
            [$leakAt->addHours(2), 'note', 'The flat upstairs had a burst pipe under the bath. Their plumber stopped it at about 1am.', false, null],
            [$leakAt->addHours(13), 'status', 'Alan from Brooks Plumbing checked the ceiling and the light: both dry and safe. The stain can be painted over once it has dried out.', true, ['from' => 'scheduled', 'to' => 'resolved']],
        ]);
        $message('tom', 'sms', $leakAt, $leakText, 'done', $leak);

        // 2. The shower, 23 days ago: fixed, and a thank-you.
        $showerAt = $at(23, '08:20');
        $shower = $issue('priya', [
            'category' => 'plumbing', 'title' => 'Shower not working', 'description' => 'The shower only runs cold and the pressure is really low since this morning. The bath taps are fine.',
            'priority' => 'routine', 'status' => 'resolved', 'source' => 'text', 'location' => 'Bathroom', 'room_id' => null,
            'contact_id' => $contacts['plumber']->id, 'reported_at' => $showerAt, 'acknowledged_at' => $showerAt->addHours(1),
            'scheduled_for' => $showerAt->addDays(2)->setTime(9, 0), 'resolved_at' => $showerAt->addDays(2)->setTime(11, 0), 'cost_final' => 9500,
        ], [
            [$showerAt->addHours(1), 'reply', 'Thanks Priya, a plumber will come on '.$showerAt->addDays(2)->format('l').' morning.', true, null],
            [$showerAt->addDays(2)->setTime(11, 0), 'status', 'New mixer cartridge fitted. Working well.', true, ['from' => 'scheduled', 'to' => 'resolved']],
        ]);
        $message('priya', 'sms', $at(20, '18:02'), "Thanks so much for sorting the shower so quickly, it's working perfectly now!", 'done', $shower);

        // 3. The gas smell, 12 days ago: made safe the same evening.
        $gasAt = $at(12, '19:05');
        $gasText = "there's a really strong smell of gas in the kitchen near the cooker what do i do";
        $gas = $issue('jess', [
            'category' => 'appliances', 'title' => 'Smell of gas in the kitchen', 'description' => $gasText,
            'priority' => 'emergency', 'status' => 'resolved', 'source' => 'text', 'location' => 'Kitchen', 'room_id' => null,
            'contact_id' => $contacts['gas']->id, 'reported_at' => $gasAt, 'acknowledged_at' => $gasAt->addMinutes(4),
            'scheduled_for' => $gasAt->addHours(14), 'resolved_at' => $gasAt->addHours(15), 'cost_final' => 9500,
        ], [
            [$gasAt->addMinutes(4), 'reply', 'Told Jess to turn the gas off at the meter, open the windows, not to touch any switches, and to call the gas emergency line on 0800 111 999.', true, null],
            [$gasAt->addHours(2), 'note', 'The gas emergency engineer found a leak at the cooker hose and capped the cooker. The rest of the gas is safe to use.', false, null],
            [$gasAt->addHours(15), 'status', 'Kiran replaced the cooker hose and tested everything. The cooker is safe to use again.', true, ['from' => 'scheduled', 'to' => 'resolved']],
        ]);
        $message('jess', 'sms', $gasAt, $gasText, 'done', $gas);

        // 4. The mould, 18 days ago (the third time of asking): survey booked.
        $dampAt = $at(18, '07:50');
        $dampText = 'hi the mould in the bedroom is getting really bad again theres black spots all over the wall behind the bed and the window frame and its making my baby cough at night. ive been wiping it with bleach but it comes back in a few days. this is the 3rd time ive told u about it and nothing has been done its RIDICULOUS. i need someone to come and sort it properly asap pls';
        $surveyOn = $this->today->addDays(2)->setTime(10, 0);
        $damp = $issue('sarah', [
            'category' => 'damp', 'title' => 'Black mould in the main bedroom', 'description' => $dampText,
            'priority' => 'urgent', 'status' => 'scheduled', 'source' => 'text', 'location' => 'Main bedroom', 'hazard' => true,
            'contact_id' => $contacts['damp']->id, 'reported_at' => $dampAt, 'acknowledged_at' => $dampAt->addHours(3),
            'scheduled_for' => $surveyOn, 'cost_estimate' => 15000,
        ], [
            [$dampAt->addHours(3), 'reply', 'Sorry Sarah, this needs sorting properly. Could you send a few photos? I\'m booking a damp specialist to find the cause.', true, null],
            [$dampAt->addDays(1), 'note', 'Photos show mould behind the bed and round the window frame. Probably condensation and a cold outside wall. Bought a dehumidifier for them in the meantime.', false, null],
            [$dampAt->addDays(2), 'status', 'Damp survey booked with Hale Damp and Mould for '.$surveyOn->format('l j F').' at 10am.', true, ['from' => 'acknowledged', 'to' => 'scheduled']],
        ]);
        $message('sarah', 'whatsapp', $dampAt, $dampText, 'done', $damp);

        // 5. The washing machine, 9 days ago: waiting for a part.
        $washAt = $at(9, '17:30');
        $issue('tom', [
            'category' => 'appliances', 'title' => 'Washing machine won\'t spin', 'description' => 'The washing machine fills and washes but won\'t spin, so the clothes come out soaking. It makes a grinding noise at the end.',
            'priority' => 'routine', 'status' => 'waiting', 'source' => 'tenant_link', 'location' => 'Kitchen', 'room_id' => null,
            'contact_id' => $contacts['appliances']->id, 'reported_at' => $washAt, 'acknowledged_at' => $washAt->addHours(16), 'cost_estimate' => 6500,
        ], [
            [$washAt->addDays(3), 'status', 'Nadia from QuickFix came: the drive belt and pump are worn. Parts ordered, back to fit them next week.', true, ['from' => 'scheduled', 'to' => 'waiting']],
        ]);

        // 6. The dripping tap, a month ago: low priority, seen.
        $tapAt = $at(30, '12:00');
        $issue('sarah', [
            'category' => 'plumbing', 'title' => 'Kitchen tap dripping', 'description' => 'The kitchen tap drips all the time, even when turned off hard.',
            'priority' => 'low', 'status' => 'acknowledged', 'source' => 'phone', 'location' => 'Kitchen',
            'reported_at' => $tapAt, 'acknowledged_at' => $tapAt->addDay(),
        ]);

        // 7. The noise complaint, 3 days ago: being looked into.
        $noiseAt = $at(3, '21:40');
        $noiseText = "Hello, I really need to raise something because I am honestly fed up. The guy in the other room has been playing loud music every night until 2 or 3am for weeks now and I have asked him nicely twice. I have work at 7am and I'm exhausted. He also leaves his dirty dishes in the sink for days and the kitchen smells. I don't want to cause drama but this is not fair on me. Could you please speak to him this week? If it carries on I will have to think about moving out. Thanks, Priya";
        $noise = $issue('priya', [
            'kind' => 'complaint', 'category' => 'sharers', 'title' => 'Late-night music from a housemate', 'description' => $noiseText,
            'priority' => 'routine', 'status' => 'acknowledged', 'source' => 'text', 'room_id' => null,
            'reported_at' => $noiseAt, 'acknowledged_at' => $noiseAt->addHours(13),
        ], [
            [$noiseAt->addHours(13), 'reply', 'Thanks for telling me, Priya. I\'ll speak to Leo this week and check in with you after.', true, null],
        ]);
        $message('priya', 'sms', $noiseAt, $noiseText, 'done', $noise);

        // Still waiting for a reply: the boiler, the pet request and the notice.
        $message('jess', 'whatsapp', $at(5, '12:15'), "Hiya, quick question, would it be ok if I got a small dog? She's a 2 year old cockapoo and very quiet, fully trained. I'd obviously pay for any damage. Let me know, thanks! Jess x");
        $message('tom', 'email', $at(2, '10:30'), "Hi Mohit, I wanted to let you know that I've found a new place closer to work so I'll be moving out. I'd like to give my notice now, so my last day would be around the end of February. Can you tell me how I get my deposit back and if you need me to do anything before I leave? Thanks for everything, it's been a great place to live. Tom");
        $message('sarah', 'whatsapp', now()->toImmutable()->subMinutes(95), "Hi Mohit hope your well. Sorry to bother you again but the boiler has stopped working again since yesterday morning and theres no hot water at all, I've tried resetting it like you showed me but it just keeps flashing red and making a clicking noise. Its really cold in the house now and my daughter has a cold. Also the kitchen tap is still dripping which I mentioned last month. Can someone come and look at it today or tomorrow? I'm in all day Thursday. Also just to let you know I paid £1,000 of the rent on Friday and will pay the rest on the 15th when I get paid, hope that's ok. Thanks, Sarah");
    }

    private function compliance($homes, array $contacts): void
    {
        $ago = fn (int $days) => $this->today->subDays($days)->toDateString();
        $gas = $contacts['gas']->id;
        $sparks = $contacts['electrician']->id;

        $items = [
            'junction-flat' => [
                'gas_safety' => ['done_on' => $ago(320), 'contact_id' => $gas],
                'boiler_service' => ['done_on' => $ago(320), 'contact_id' => $gas],
                'eicr' => ['done_on' => $this->today->subYears(5)->addDays(160)->toDateString(), 'contact_id' => $sparks, 'notes' => 'Satisfactory. No C1 or C2 items.'],
                'epc' => ['done_on' => $this->today->subYears(3)->toDateString(), 'reference' => 'Rating C (70)'],
                'alarms' => ['done_on' => $ago(6), 'notes' => 'Tested at every changeover. Smoke alarms in the hall, living room and each bedroom, CO alarm by the boiler.'],
                'insurance' => ['done_on' => $ago(150), 'reference' => 'Short-let and landlord policy SAMPLE-55190', 'notes' => 'Covers guests on short stays as well as tenants.'],
                'legionella' => ['done_on' => $ago(150)],
                'fire_risk' => ['done_on' => $ago(150), 'notes' => 'Done before the first short stay: fire blanket and extinguisher in the kitchen, escape plan on the front door.'],
                'lease_consent' => ['done_on' => $ago(160), 'reference' => 'Council letter', 'notes' => 'Written consent from the council (the freeholder) to let the flat for short stays as well as by the month.'],
            ],
            'ravenscourt-flat' => [
                'gas_safety' => ['done_on' => $ago(240), 'contact_id' => $gas],
                'boiler_service' => ['done_on' => $ago(240), 'contact_id' => $gas],
                'eicr' => ['done_on' => $this->today->subYears(2)->toDateString(), 'contact_id' => $sparks],
                'alarms' => ['done_on' => $ago(280), 'notes' => 'Tested when Leo moved in.'],
                'insurance' => ['done_on' => $ago(250), 'reference' => 'Policy SAMPLE-55120'],
                'legionella' => ['done_on' => $ago(420)],
            ],
            'park-flat' => [
                'gas_safety' => ['done_on' => $ago(200), 'contact_id' => $gas],
                'boiler_service' => ['done_on' => $ago(200), 'contact_id' => $gas],
                'eicr' => ['done_on' => $this->today->subYears(5)->subDays(95)->toDateString(), 'contact_id' => $sparks],
                'alarms' => ['done_on' => $ago(150)],
                'insurance' => ['done_on' => $ago(250), 'reference' => 'Policy SAMPLE-55120'],
                'legionella' => ['done_on' => $ago(300)],
                'lease_consent' => ['done_on' => '2019-04-01', 'reference' => 'Council letter, April 2019', 'notes' => 'Written permission from the council to let the rooms.'],
            ],
            'hill-house' => [
                'gas_safety' => ['done_on' => $ago(361), 'contact_id' => $gas],
                'boiler_service' => ['done_on' => $ago(361), 'contact_id' => $gas],
                'eicr' => ['done_on' => $ago(730), 'contact_id' => $sparks],
                'epc' => ['done_on' => $this->today->subYears(5)->toDateString(), 'reference' => 'Rating D (61)', 'notes' => 'Needs to reach C by 1 October 2030 if the rules go ahead as planned.'],
                'alarms' => ['done_on' => $ago(500), 'notes' => 'Checked at the start of the tenancy.'],
                'insurance' => ['done_on' => $ago(250), 'reference' => 'Policy SAMPLE-55120'],
                'legionella' => ['done_on' => $ago(500)],
            ],
            'surrey-hills-cottage' => [
                'eicr' => ['done_on' => $ago(600), 'contact_id' => $sparks],
                'epc' => ['done_on' => $ago(970), 'reference' => 'Rating D (58)'],
                'alarms' => ['done_on' => $ago(40), 'notes' => 'Tested at every changeover by Maria.'],
                'insurance' => ['done_on' => $ago(120), 'reference' => 'Holiday let policy SAMPLE-77031'],
                'legionella' => ['done_on' => $ago(200), 'notes' => 'Run the taps and shower for a few minutes after a quiet week.'],
                'fire_risk' => ['done_on' => $ago(100)],
            ],
        ];

        foreach ($items as $slug => $types) {
            foreach ($types as $type => $data) {
                ComplianceItem::query()->create($data + ['property_id' => $homes[$slug]->id, 'type' => $type, 'is_sample' => true]);
            }
        }
    }

    /** offset in, offset out, platform, status, guest, guests, total, payout, notes */
    private const COTTAGE_STAYS = [
        [-58, -56, 'airbnb', 'confirmed', 'Hannah (Airbnb)', 2, 33000, 28000, null],
        [-23, -21, 'direct', 'confirmed', 'Emma Lawson', 4, 42000, 42000, 'Friends of the family. Paid by bank transfer.'],
        [-9, -7, 'airbnb', 'confirmed', 'Daniel (Airbnb)', 2, 31000, 26400, null],
        [-2, 0, 'airbnb', 'confirmed', 'Grace (Airbnb)', 3, 34000, 28900, 'Walking weekend: asked about Box Hill routes.'],
        [5, 7, 'booking', 'confirmed', 'Booking.com guest', 2, 32000, 27200, null],
        [17, 21, 'direct', 'confirmed', 'The Patel family', 4, 98000, 98000, 'Christmas stay. Deposit paid, rest due a week before.'],
        [24, 27, 'airbnb', 'confirmed', 'Oliver (Airbnb)', 4, 72000, 61200, null],
        [29, 33, 'other', 'blocked', null, null, null, null, 'Kept free for decorating the bathroom.'],
        [40, 42, 'direct', 'enquiry', 'Lucy Grant', 2, 30000, null, 'Asked by email. Waiting for her to confirm.'],
    ];

    /** Junction Flat, rented by the month or for short stays: stays of three nights or more. */
    private const FLAT_STAYS = [
        [-44, -40, 'airbnb', 'confirmed', 'Sofia (Airbnb)', 4, 94500, 80300, 'A family visiting London. Asked about Battersea Park.'],
        [-26, -19, 'direct', 'confirmed', 'Kemi Okafor', 3, 160500, 160500, 'Between homes while her flat is being fixed. Paid by bank transfer.'],
        [-10, -6, 'booking', 'confirmed', 'Booking.com guest', 2, 94500, 78400, null],
        [3, 6, 'airbnb', 'confirmed', 'Jun (Airbnb)', 5, 72500, 61600, 'Arriving late, about 10pm. Key safe code sent.'],
        [12, 16, 'airbnb', 'confirmed', 'Marta (Airbnb)', 4, 94500, 80300, null],
        [21, 26, 'direct', 'confirmed', 'The Nguyen family', 5, 116500, 116500, 'New Year with family in Battersea. Deposit paid, rest due a week before.'],
    ];

    /**
     * @param  list<array{0: int, 1: int, 2: string, 3: string, 4: ?string, 5: ?int, 6: ?int, 7: ?int, 8: ?string}>  $rows
     * @return list<Booking>
     */
    private function bookings(Property $home, array $rows): array
    {
        $day = fn (int $offset) => $this->today->addDays($offset)->toDateString();
        $cleaning = $home->let_type === 'short_stay' ? 5500 : 6500;

        $bookings = [];
        foreach ($rows as [$in, $out, $platform, $status, $guest, $guests, $total, $payout, $notes]) {
            $booking = Booking::query()->create([
                'property_id' => $home->id, 'platform' => $platform, 'status' => $status,
                'guest_name' => $guest, 'guests' => $guests, 'check_in' => $day($in), 'check_out' => $day($out),
                'total_amount' => $total, 'payout_amount' => $payout, 'cleaning_fee' => $status === 'confirmed' ? $cleaning : null,
                'cleaned' => $out < 0, 'notes' => $notes, 'is_sample' => true,
            ]);

            if ($status === 'confirmed' && $in <= 0 && $payout) {
                Payment::query()->create([
                    'booking_id' => $booking->id, 'amount' => $payout,
                    'paid_on' => $this->today->addDays(min($in + 1, 0))->toDateString(),
                    'method' => $platform === 'direct' ? 'bank' : 'platform',
                    'reference' => $platform === 'direct' ? strtoupper(Str::afterLast((string) $guest, ' ')).' STAY' : ($platform === 'booking' ? 'Booking.com payout' : 'Airbnb payout'),
                    'recorded_by' => $this->userId, 'is_sample' => true,
                ]);
            }
            $bookings[] = $booking;
        }

        return $bookings;
    }

    private function expenses($homes, array $contacts, array $bookings): void
    {
        $ago = fn (int $days) => $this->today->subDays($days)->toDateString();
        $add = fn (array $row) => Expense::query()->create($row + ['is_sample' => true]);
        $issue = fn (string $title) => Issue::query()->where('title', $title)->value('id');

        foreach (['junction-flat' => 320, 'park-flat' => 200, 'hill-house' => 361, 'ravenscourt-flat' => 240] as $slug => $days) {
            $add(['property_id' => $homes[$slug]->id, 'contact_id' => $contacts['gas']->id, 'category' => 'certificates', 'description' => 'Gas safety check and boiler service', 'supplier' => 'Mistry Heating and Gas', 'amount' => 9500, 'paid_on' => $ago($days)]);
        }

        $add(['property_id' => $homes['park-flat']->id, 'issue_id' => $issue('Water coming through the bathroom ceiling'), 'contact_id' => $contacts['plumber']->id, 'category' => 'repairs', 'description' => 'Emergency call-out: leak from the flat above', 'supplier' => 'Brooks Plumbing', 'amount' => 18000, 'paid_on' => $ago(24)]);
        $add(['property_id' => $homes['ravenscourt-flat']->id, 'issue_id' => $issue('Shower not working'), 'contact_id' => $contacts['plumber']->id, 'category' => 'repairs', 'description' => 'New shower mixer cartridge', 'supplier' => 'Brooks Plumbing', 'amount' => 9500, 'paid_on' => $ago(21)]);
        $add(['property_id' => $homes['park-flat']->id, 'issue_id' => $issue('Smell of gas in the kitchen'), 'contact_id' => $contacts['gas']->id, 'category' => 'repairs', 'description' => 'Replace cooker hose after gas leak', 'supplier' => 'Mistry Heating and Gas', 'amount' => 9500, 'paid_on' => $ago(11)]);
        $add(['property_id' => $homes['park-flat']->id, 'issue_id' => $issue('Washing machine won\'t spin'), 'contact_id' => $contacts['appliances']->id, 'category' => 'repairs', 'description' => 'Washing machine belt and pump (to pay when fitted)', 'supplier' => 'QuickFix Appliances', 'amount' => 6500, 'due_on' => $this->today->addDays(5)->toDateString()]);
        $add(['property_id' => $homes['hill-house']->id, 'issue_id' => $issue('Black mould in the main bedroom'), 'contact_id' => $contacts['damp']->id, 'category' => 'repairs', 'description' => 'Damp survey', 'supplier' => 'Hale Damp and Mould', 'amount' => 15000, 'due_on' => $this->today->addDays(2)->toDateString()]);
        $add(['category' => 'insurance', 'description' => 'Landlord insurance, the London homes (yearly)', 'supplier' => 'Sample Insurance Ltd', 'amount' => 126000, 'paid_on' => $ago(250)]);
        $add(['property_id' => $homes['surrey-hills-cottage']->id, 'category' => 'insurance', 'description' => 'Holiday let insurance (yearly)', 'supplier' => 'Sample Insurance Ltd', 'amount' => 54000, 'paid_on' => $ago(120)]);
        $add(['category' => 'professional', 'description' => 'Accountant: tax return', 'supplier' => 'Sample Accountants', 'amount' => 45000, 'paid_on' => $ago(300)]);

        // Council tax the owner pays: at the shared flats, because the council charges the
        // owner when a home is let room by room (bills aren't included in the rent), and at
        // Junction Flat while it takes short stays rather than a tenant by the month.
        foreach ([0, 1, 2] as $monthsAgo) {
            $on = $this->today->subMonthsNoOverflow($monthsAgo)->startOfMonth()->addDays(4)->min($this->today)->toDateString();
            foreach (['junction-flat' => [9600, 'Wandsworth Council'], 'park-flat' => [8400, 'Wandsworth Council'], 'ravenscourt-flat' => [11100, 'Hammersmith and Fulham Council']] as $slug => [$councilTax, $council]) {
                $add(['property_id' => $homes[$slug]->id, 'category' => 'council_tax', 'description' => 'Council tax', 'supplier' => $council, 'amount' => $councilTax, 'paid_on' => $on]);
            }
        }

        // A clean after each stay that has ended, and the platform's fee.
        foreach ($bookings as $booking) {
            if ($booking->status !== 'confirmed' || $booking->check_out->gt($this->today)) {
                continue;
            }
            $cleaner = $booking->property_id === $homes['junction-flat']->id ? $contacts['flat_cleaner'] : $contacts['cleaner'];
            $add(['property_id' => $booking->property_id, 'contact_id' => $cleaner->id, 'category' => 'cleaning', 'description' => 'Changeover clean', 'supplier' => $cleaner->company, 'amount' => (int) $booking->cleaning_fee, 'paid_on' => $booking->check_out->toDateString()]);
            if ($booking->platform !== 'direct' && $booking->total_amount && $booking->payout_amount) {
                $site = $booking->platform === 'booking' ? 'Booking.com' : 'Airbnb';
                $add(['property_id' => $booking->property_id, 'category' => 'platform_fees', 'description' => $site.' fee for '.$booking->check_in->format('j M').' stay', 'supplier' => $site, 'amount' => $booking->total_amount - $booking->payout_amount, 'paid_on' => $booking->check_in->toDateString()]);
            }
        }
    }

    private function enquiries($homes): void
    {
        $ravenscourt = $homes['ravenscourt-flat'];
        $room1 = $ravenscourt->rooms->firstWhere('slug', 'room-1');
        $junction = $homes['junction-flat'];

        Enquiry::query()->create(['type' => 'rent', 'property_id' => $ravenscourt->id, 'room_id' => $room1?->id, 'name' => 'Ella Thompson', 'email' => 'ella@example.com', 'phone' => '07700 900401', 'message' => "Hi, I'm a junior doctor starting at Charing Cross Hospital in January and I'm looking for a room nearby. Is Room 1 still free? I don't smoke and I'm quiet.", 'move_in_on' => $this->today->addMonth()->startOfMonth()->addDays(9)->toDateString(), 'status' => 'new', 'created_at' => now()->subHours(20), 'is_sample' => true]);

        $kwame = Enquiry::query()->create(['type' => 'viewing', 'property_id' => $ravenscourt->id, 'room_id' => $room1?->id, 'name' => 'Kwame Asante', 'email' => 'kwame@example.com', 'phone' => '07700 900402', 'message' => 'Could I come and see the room one evening this week?', 'preferred_times' => [['date' => $this->today->addDays(3)->toDateString(), 'part' => 'evening']], 'status' => 'viewing', 'created_at' => now()->subDays(2), 'is_sample' => true]);
        Viewing::query()->create(['enquiry_id' => $kwame->id, 'property_id' => $ravenscourt->id, 'room_id' => $room1?->id, 'name' => 'Kwame Asante', 'phone' => '07700 900402', 'email' => 'kwame@example.com', 'starts_at' => $this->today->addDays(3)->setTime(18, 30), 'status' => 'booked', 'is_sample' => true]);
        Viewing::query()->create(['property_id' => $ravenscourt->id, 'room_id' => $room1?->id, 'name' => 'Ella Thompson', 'phone' => '07700 900401', 'email' => 'ella@example.com', 'starts_at' => $this->today->setTime(16, 0), 'status' => 'booked', 'notes' => 'Coming after her shift. Priya has said she can show her round if needed.', 'is_sample' => true]);

        // Junction Flat can be rented by the month or booked for a short stay: someone asking each way.
        Enquiry::query()->create(['type' => 'short_stay', 'property_id' => $junction->id, 'name' => 'Aiden Walsh', 'email' => 'aiden@example.com', 'phone' => '07700 900403', 'message' => 'Hi, is the flat free for a week over the February half term? Two adults and two children, visiting grandparents in Wandsworth.', 'check_in' => $this->today->addDays(60)->toDateString(), 'check_out' => $this->today->addDays(67)->toDateString(), 'guests' => 4, 'status' => 'new', 'created_at' => now()->subHours(6), 'is_sample' => true]);
        Enquiry::query()->create(['type' => 'rent', 'property_id' => $junction->id, 'name' => 'Ruth Adeyemi', 'email' => 'ruth@example.com', 'message' => "Hello, could we rent the whole flat by the month? We're three friends who all work in central London. How much would the bills be on top of the rent?", 'move_in_on' => $this->today->addMonthsNoOverflow(3)->startOfMonth()->toDateString(), 'status' => 'new', 'created_at' => now()->subDays(1)->subHours(5), 'is_sample' => true]);

        Enquiry::query()->create(['type' => 'short_stay', 'property_id' => $homes['surrey-hills-cottage']->id, 'name' => 'Lucy Grant', 'email' => 'lucy@example.com', 'message' => 'Is the cottage free for a weekend in February? It would be two of us, for walking.', 'check_in' => $this->today->addDays(40)->toDateString(), 'check_out' => $this->today->addDays(42)->toDateString(), 'guests' => 2, 'status' => 'replied', 'created_at' => now()->subDays(4), 'is_sample' => true]);
        Enquiry::query()->create(['type' => 'general', 'property_id' => $homes['hill-house']->id, 'name' => 'Ben Clarke', 'email' => 'ben@example.com', 'message' => 'Does the house come with parking? Please let me know when it is next available.', 'status' => 'new', 'created_at' => now()->subDays(1)->subHours(3), 'is_sample' => true]);

        // Landlords asking to have their own homes let or looked after (the Landlords page).
        Enquiry::query()->create(['type' => 'landlord', 'name' => 'Margaret Osei', 'email' => 'margaret@example.com', 'phone' => '07700 900404', 'message' => "I'm moving to Edinburgh for work next year and want to keep my flat near Battersea Park. Could you find a tenant and look after it while I'm away?", 'details' => ['service' => 'full_management', 'area' => 'Battersea, SW11', 'property_type' => 'flat', 'bedrooms' => 2, 'situation' => 'empty', 'homes' => 1], 'status' => 'new', 'created_at' => now()->subHours(9), 'is_sample' => true]);
        Enquiry::query()->create(['type' => 'landlord', 'name' => 'Daniel Brooks', 'email' => 'daniel@example.com', 'message' => 'We have two houses in Guildford. The tenants in one are leaving in March. What would you charge to find new tenants?', 'details' => ['service' => 'tenant_find', 'area' => 'Guildford, GU1', 'property_type' => 'house', 'bedrooms' => 3, 'situation' => 'let', 'homes' => 2], 'status' => 'replied', 'created_at' => now()->subDays(3), 'is_sample' => true]);
    }

    private function tasks(array $tenancies): void
    {
        $petAsked = $this->today->subDays(5);

        Task::query()->create(['title' => 'Take photos of Room 1 at Ravenscourt Flat for the advert', 'due_on' => $this->today->addDay()->toDateString(), 'created_by' => $this->userId, 'is_sample' => true]);
        Task::query()->create(['title' => 'Answer Jess about the dog', 'details' => 'Tenants can ask to keep a pet, and the answer is due within 28 days. You can only say no for a good reason, for example if the lease of the building forbids pets. Check the council lease for Park Flat first.', 'due_on' => $petAsked->addDays(28)->toDateString(), 'taskable_type' => 'tenancy', 'taskable_id' => $tenancies['jess']->id, 'created_by' => $this->userId, 'is_sample' => true]);
        Task::query()->create(['title' => 'Get quotes for a new boiler at Hill House', 'details' => 'It keeps breaking down. Ask Kiran and one other Gas Safe engineer.', 'due_on' => $this->today->addDays(14)->toDateString(), 'created_by' => $this->userId, 'is_sample' => true]);
        Task::query()->create(['title' => 'Advertise Tom\'s room at Park Flat', 'details' => 'Tom has given notice. Set the rent before advertising: under the new rules you cannot accept offers above the advertised rent.', 'due_on' => $this->today->addDays(21)->toDateString(), 'taskable_type' => 'tenancy', 'taskable_id' => $tenancies['tom']->id, 'created_by' => $this->userId, 'is_sample' => true]);
    }
}
