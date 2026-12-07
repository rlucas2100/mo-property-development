<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Enquiry;
use App\Models\Tenancy;
use App\Models\Viewing;
use Carbon\CarbonImmutable;

/**
 * Keeps the promise on the privacy page: "Enquiries that don't lead to a
 * tenancy or booking are deleted within 12 months."
 *
 * Twelve months after an enquiry arrives it is deleted, with the activity
 * lines that name the person. An enquiry that became a tenancy is kept,
 * because the tenancy record needs it. Old viewings keep their date and home
 * (for the calendar) but lose the name, phone, email and notes. The lettings
 * statistics keep their counts: they never held names.
 */
class EnquiryRetention
{
    public const MONTHS = 12;

    /** What an old viewing shows instead of the person's name. */
    public const REMOVED = 'Name removed after 12 months';

    /** @return array{enquiries: int, viewings: int, activity: int} */
    public function run(?CarbonImmutable $now = null): array
    {
        $cutoff = ($now ?? CarbonImmutable::now())->subMonthsNoOverflow(self::MONTHS);

        // Enquiries that became tenancies: the tenancy needs them.
        $tenancyEnquiries = Tenancy::query()->whereNotNull('enquiry_id')->pluck('enquiry_id');

        $old = Enquiry::query()
            ->where('created_at', '<', $cutoff)
            ->whereNotIn('id', $tenancyEnquiries)
            ->pluck('id');

        $activity = Activity::query()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('subject_type', (new Enquiry)->getMorphClass())->whereIn('subject_id', $old))
                // "Viewing booked with ..." lines name the person but belong to the home.
                ->orWhere(fn ($q) => $q->where('action', 'viewing_booked')->where('created_at', '<', $cutoff)))
            ->delete();

        $enquiries = $old->isEmpty() ? 0 : Enquiry::query()->whereIn('id', $old)->delete();

        $viewings = Viewing::query()
            ->where('starts_at', '<', $cutoff)
            ->where(fn ($q) => $q->whereNull('enquiry_id')->orWhereNotIn('enquiry_id', $tenancyEnquiries))
            ->where(fn ($q) => $q->where('name', '!=', self::REMOVED)->orWhereNotNull('phone')->orWhereNotNull('email')->orWhereNotNull('notes'))
            ->update(['name' => self::REMOVED, 'phone' => null, 'email' => null, 'notes' => null]);

        return ['enquiries' => $enquiries, 'viewings' => $viewings, 'activity' => $activity];
    }
}
