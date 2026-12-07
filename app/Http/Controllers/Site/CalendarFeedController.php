<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\User;
use App\Services\CalendarEvents;
use App\Services\IcsFeed;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;

/**
 * Calendar links (.ics) that other apps read:
 *  - availability: one home's busy nights, for Airbnb or Booking.com to import, so
 *    a direct booking blocks those nights there too. No guest details.
 *  - private: everything (stays, viewings, repairs, certificates) for one person's
 *    phone calendar. The link is secret; making a new one stops the old one.
 */
class CalendarFeedController extends Controller
{
    public function availability(Property $property, string $token, CalendarEvents $events, IcsFeed $feed): Response
    {
        abort_unless(hash_equals(self::availabilityToken($property), $token), 404);

        return $this->ics($feed->render($property->name.' availability', $events->busyNights($property)), $property->slug.'.ics');
    }

    public function private(string $token, CalendarEvents $events, IcsFeed $feed): Response
    {
        abort_unless(strlen($token) === 40, 404);

        $user = User::query()->whereNotNull('preferences')->get()
            ->first(fn (User $u) => is_string($u->preferences['calendar_token'] ?? null) && hash_equals($u->preferences['calendar_token'], $token));
        abort_unless($user, 404);

        $today = CarbonImmutable::today();

        return $this->ics($feed->render(setting('brand_name'), $events->between($today->subDays(60), $today->addYear())), 'calendar.ics');
    }

    /** Stable for each home, secret, and changes if the app key ever changes. */
    public static function availabilityToken(Property $property): string
    {
        return substr(hash_hmac('sha256', 'availability|'.$property->id, (string) config('app.key')), 0, 32);
    }

    public static function availabilityUrl(Property $property): string
    {
        return route('calendar.availability', ['property' => $property, 'token' => self::availabilityToken($property)]);
    }

    private function ics(string $body, string $name): Response
    {
        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="'.$name.'"',
            'Cache-Control' => 'private, max-age=900',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
