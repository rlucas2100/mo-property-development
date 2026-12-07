<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use App\Support\Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads the calendar link that Airbnb or Booking.com gives a listing ("Export
 * calendar") and keeps the bookings list in step: new stays are added, moved stays
 * updated, and future stays that disappear from the feed are marked cancelled.
 *
 * These feeds carry no guest names or prices, so imported stays show as "Airbnb
 * guest" until Mohit adds the details. Booking.com marks bookings and blocked dates
 * the same way ("CLOSED - Not available"), so its events count as bookings: that
 * keeps the 90-night count on the safe side.
 */
class IcalImporter
{
    /** @return array{added: int, updated: int, cancelled: int, error: ?string} */
    public function sync(Property $property): array
    {
        $empty = ['added' => 0, 'updated' => 0, 'cancelled' => 0, 'error' => null];
        $url = trim((string) $property->ical_url);

        if ($url === '') {
            return $empty;
        }
        if (! str_starts_with($url, 'https://')) {
            return ['error' => 'The calendar link must start with https://'] + $empty;
        }

        try {
            $response = Http::timeout(20)->withHeaders(['Accept' => 'text/calendar'])->get($url);
        } catch (Throwable) {
            return ['error' => 'Could not reach the calendar link. Check it and try again.'] + $empty;
        }

        if (! $response->successful() || ! str_contains($response->body(), 'BEGIN:VCALENDAR')) {
            return ['error' => 'The link did not send back a calendar (code '.$response->status().'). Copy it again from the listing.'] + $empty;
        }

        $stats = $this->import($property, $response->body());
        $property->forceFill(['ical_synced_at' => now()])->saveQuietly();

        return $stats;
    }

    /** @return array{added: int, updated: int, cancelled: int, error: ?string} */
    public function import(Property $property, string $ics): array
    {
        $stats = ['added' => 0, 'updated' => 0, 'cancelled' => 0, 'error' => null];
        $platform = $this->platformFor($property, $ics);
        $seen = [];

        foreach ($this->parse($ics) as $event) {
            if (! $event['uid'] || ! $event['start'] || ! $event['end'] || $event['end']->lessThanOrEqualTo($event['start'])) {
                continue;
            }
            $seen[] = $event['uid'];

            $status = $event['blocked'] && $platform !== 'booking' ? 'blocked' : 'confirmed';
            $booking = Booking::firstOrNew(['property_id' => $property->id, 'external_uid' => mb_substr($event['uid'], 0, 255)]);
            $booking->fill([
                'platform' => $platform,
                'status' => $status,
                'check_in' => $event['start']->toDateString(),
                'check_out' => $event['end']->toDateString(),
            ]);

            if (! $booking->exists) {
                $booking->guest_name = $status === 'confirmed' ? Catalog::label(Catalog::BOOKING_PLATFORMS, $platform).' guest' : null;
                $booking->notes = mb_substr($event['url'] ? 'Reservation: '.$event['url'] : 'Imported from the calendar link', 0, 500);
                $booking->save();
                $stats['added']++;
            } elseif ($booking->isDirty()) {
                $booking->save();
                $stats['updated']++;
            }
        }

        // Future stays that came from this feed but have gone from it were cancelled.
        Booking::query()
            ->where('property_id', $property->id)
            ->whereNotNull('external_uid')
            ->when($seen !== [], fn ($q) => $q->whereNotIn('external_uid', $seen))
            ->whereDate('check_in', '>=', CarbonImmutable::today())
            ->where('status', '!=', 'cancelled')
            ->get()
            ->each(function (Booking $booking) use (&$stats) {
                $booking->update(['status' => 'cancelled']);
                $stats['cancelled']++;
            });

        return $stats;
    }

    /**
     * The events in an iCalendar file, with only what a booking needs.
     *
     * @return list<array{uid: ?string, start: ?CarbonImmutable, end: ?CarbonImmutable, summary: string, url: ?string, blocked: bool}>
     */
    public function parse(string $ics): array
    {
        $ics = str_replace(["\r\n", "\r"], "\n", $ics);
        $ics = preg_replace("/\n[ \t]/", '', $ics) ?? $ics;   // long lines are folded onto the next line

        if (! preg_match_all('/^BEGIN:VEVENT$(.*?)^END:VEVENT$/ms', $ics, $matches)) {
            return [];
        }

        $events = [];
        foreach ($matches[1] as $block) {
            $props = [];
            foreach (explode("\n", trim($block)) as $line) {
                if (! str_contains($line, ':')) {
                    continue;
                }
                [$nameAndParams, $value] = explode(':', $line, 2);
                $name = strtoupper(explode(';', $nameAndParams)[0]);
                $props[$name] ??= $this->unescape($value);
            }

            $summary = $props['SUMMARY'] ?? '';
            preg_match('~https?://[^\s<>"]+~', $props['DESCRIPTION'] ?? '', $url);

            $events[] = [
                'uid' => isset($props['UID']) ? trim($props['UID']) : null,
                'start' => $this->date($props['DTSTART'] ?? null),
                'end' => $this->date($props['DTEND'] ?? null),
                'summary' => $summary,
                'url' => $url[0] ?? null,
                'blocked' => preg_match('/not available|blocked|closed|unavailable/i', $summary) === 1
                    && preg_match('/reserved|reservation|booked/i', $summary) !== 1,
            ];
        }

        return $events;
    }

    private function date(?string $value): ?CarbonImmutable
    {
        if ($value === null || ! preg_match('/^(\d{4})(\d{2})(\d{2})/', trim($value), $d)) {
            return null;
        }

        return CarbonImmutable::create((int) $d[1], (int) $d[2], (int) $d[3]);
    }

    private function unescape(string $value): string
    {
        return strtr(trim($value), ['\\n' => "\n", '\\N' => "\n", '\\,' => ',', '\\;' => ';', '\\\\' => '\\']);
    }

    private function platformFor(Property $property, string $ics): string
    {
        $haystack = strtolower($property->ical_url.' '.substr($ics, 0, 400));

        return match (true) {
            str_contains($haystack, 'airbnb') => 'airbnb',
            str_contains($haystack, 'booking.com') => 'booking',
            default => 'other',
        };
    }
}
