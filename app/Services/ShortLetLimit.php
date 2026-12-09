<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use Carbon\CarbonImmutable;

/**
 * In Greater London a whole home may be let for short stays (under 90 nights
 * in a row) for at most 90 nights in a calendar year without planning
 * permission (Deregulation Act 2015). This counts the nights booked.
 */
class ShortLetLimit
{
    public const LIMIT = 90;

    public function nights(Property $property, ?int $year = null): int
    {
        $year ??= (int) CarbonImmutable::today()->year;
        $yearStart = CarbonImmutable::create($year, 1, 1);
        $yearEnd = CarbonImmutable::create($year + 1, 1, 1);

        return (int) Booking::query()
            ->where('property_id', $property->id)
            ->let()
            ->where('check_in', '<', $yearEnd->toDateString())
            ->where('check_out', '>', $yearStart->toDateString())
            ->get()
            ->sum(function (Booking $booking) use ($yearStart, $yearEnd) {
                $from = CarbonImmutable::parse($booking->check_in)->max($yearStart);
                $to = CarbonImmutable::parse($booking->check_out)->min($yearEnd);

                return max(0, (int) $from->diffInDays($to));
            });
    }

    /** @return array{applies: bool, nights: int, limit: int, left: int, level: string} */
    public function status(Property $property, ?int $year = null): array
    {
        $applies = $property->isLondon() && $property->takesShortStays();
        $nights = $this->nights($property, $year);
        $left = max(0, self::LIMIT - $nights);

        return [
            'applies' => $applies,
            'nights' => $nights,
            'limit' => self::LIMIT,
            'left' => $left,
            'level' => ! $applies ? 'none' : ($nights >= self::LIMIT ? 'over' : ($nights >= 75 ? 'close' : 'fine')),
        ];
    }
}
