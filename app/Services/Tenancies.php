<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Charge;
use App\Models\Enquiry;
use App\Models\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Starting, changing and ending tenancies, keeping everything that depends on
 * them in step: rent charges, and whether the room or home shows as free on
 * the website.
 */
class Tenancies
{
    public function __construct(private RentLedger $ledger) {}

    /** A sensible status for a tenancy, from its dates. */
    public static function statusFor(CarbonImmutable $startsOn, ?CarbonImmutable $endsOn, ?CarbonImmutable $today = null): string
    {
        $today ??= CarbonImmutable::today();

        return match (true) {
            $endsOn !== null && $endsOn->lt($today) => 'ended',
            $startsOn->gt($today) => 'upcoming',
            $endsOn !== null => 'ending',
            default => 'active',
        };
    }

    public function start(array $data): Tenancy
    {
        return DB::transaction(function () use ($data) {
            $data['status'] ??= self::statusFor(
                CarbonImmutable::parse($data['starts_on']),
                isset($data['ends_on']) ? CarbonImmutable::parse($data['ends_on']) : null,
            );

            $tenancy = Tenancy::query()->create($data);
            $tenancy->issuePortalToken();
            if ($tenancy->enquiry_id) {
                Enquiry::query()->whereKey($tenancy->enquiry_id)->whereNotIn('status', ['closed', 'spam'])
                    ->update(['status' => 'closed', 'updated_at' => now()]);
            }
            $this->ledger->generate($tenancy);
            $this->updateAvailability($tenancy);

            Activity::log('tenancy_started', $tenancy->tenant->fullName().' added at '.$tenancy->placeName(), $tenancy);

            return $tenancy;
        });
    }

    /**
     * After a tenancy has been edited: fix rent charges and availability.
     *
     * @param  array<string, mixed>  $before  the original values of anything that changed
     * @return list<string> plain sentences about what else changed, for the message after saving
     */
    public function changed(Tenancy $tenancy, array $before): array
    {
        $notes = [];

        DB::transaction(function () use ($tenancy, $before, &$notes) {
            $rentChanged = array_key_exists('rent_amount', $before);
            if ($rentChanged) {
                // Charges not yet due are made again below, at the new rent.
                Charge::query()->where('tenancy_id', $tenancy->id)->where('kind', 'rent')->where('due_on', '>', today())->delete();
            }

            if (array_intersect(['starts_on', 'ends_on', 'rent_due_day', 'rent_frequency', 'status'], array_keys($before))) {
                $this->reconcileCharges($tenancy);
            }

            $this->ledger->generate($tenancy);

            if ($rentChanged) {
                $notes[] = 'Rent from the next due date uses the new amount.';
            }

            if (array_key_exists('status', $before) || array_key_exists('ends_on', $before)) {
                if ($note = $this->updateAvailability($tenancy)) {
                    $notes[] = $note;
                }
            }
        });

        return $notes;
    }

    /**
     * Remove rent charges that no longer match the tenancy's dates (a new
     * start or end date, or a different due day). The ledger then makes the
     * right ones. Past charges that still match are kept as they are, so an
     * old rent stays at the amount it was.
     */
    private function reconcileCharges(Tenancy $tenancy): void
    {
        if ($tenancy->status === 'ended' && $tenancy->ends_on === null) {
            return;
        }

        $existing = Charge::query()->where('tenancy_id', $tenancy->id)->where('kind', 'rent')->get();
        $until = CarbonImmutable::today()->addDays(7);
        $latest = $existing->max('due_on');
        if ($latest && CarbonImmutable::parse($latest)->gt($until)) {
            $until = CarbonImmutable::parse($latest);
        }

        $expected = collect($this->ledger->periods($tenancy, $until))
            ->map(fn (array $p) => $p[0]->toDateString().'|'.$p[1]->toDateString())
            ->flip();

        foreach ($existing as $charge) {
            if (! $expected->has($charge->period_start?->toDateString().'|'.$charge->period_end?->toDateString())) {
                $charge->delete();
            }
        }
    }

    /** Show the room (or the whole home) as let, reserved or free on the website. */
    private function updateAvailability(Tenancy $tenancy): ?string
    {
        $target = $tenancy->room ?? $tenancy->property;
        if (! $target) {
            return null;
        }

        $others = Tenancy::query()->whereKeyNot($tenancy->id)
            ->where('property_id', $tenancy->property_id)
            ->where('room_id', $tenancy->room_id)
            ->whereIn('status', ['upcoming', 'active'])
            ->exists();
        if ($others) {
            return null;     // someone else is already lined up, leave it alone
        }

        $isRoom = $tenancy->room !== null;
        $name = $isRoom ? $tenancy->room->name : $tenancy->property->name;

        switch ($tenancy->status) {
            case 'upcoming':
            case 'active':
                if ($target->availability !== 'let') {
                    $target->update(['availability' => $tenancy->status === 'upcoming' && $isRoom ? 'reserved' : 'let', 'available_from' => null]);

                    return $name.' now shows as let on the website.';
                }

                return null;
            case 'ending':
                $free = $tenancy->ends_on?->addDay();
                $target->update([
                    'availability' => $isRoom ? 'let' : 'coming_soon',
                    'available_from' => $free,
                ]);

                return $free ? $name.' shows as free from '.$free->format('j F').' on the website.' : null;
            case 'ended':
                $target->update(['availability' => 'available', 'available_from' => null]);

                return $name.' now shows as available on the website.';
        }

        return null;
    }
}
