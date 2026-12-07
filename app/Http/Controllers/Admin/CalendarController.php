<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\CalendarFeedController;
use App\Models\Property;
use App\Services\CalendarEvents;
use App\Services\ShortLetLimit;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Everything with a date in one calendar, plus links for phones and booking sites. */
class CalendarController extends Controller
{
    public function index(Request $request, ShortLetLimit $limits): Response
    {
        $token = $request->user()->preferences['calendar_token'] ?? null;

        return Inertia::render('admin/Calendar/Index', [
            'types' => collect(CalendarEvents::TYPES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'homes' => Lookups::homes(),
            'privateFeedUrl' => is_string($token) ? route('calendar.private', ['token' => $token]) : null,
            'shortStays' => Property::query()->where('let_type', 'short_stay')->whereNot('status', 'archived')->with('area')->get()
                ->map(fn (Property $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'feedUrl' => CalendarFeedController::availabilityUrl($p),
                    'icalLinked' => (bool) $p->ical_url,
                    'syncedAt' => $p->ical_synced_at?->toIso8601String(),
                    'limit' => $limits->status($p),
                ])->values(),
            'canManageBookings' => $request->user()->can('manage bookings'),
        ]);
    }

    /** Events for the calendar between two dates, as JSON (FullCalendar asks for each range it shows). */
    public function events(Request $request, CalendarEvents $events): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::in(array_keys(CalendarEvents::TYPES))],
            'property' => ['nullable', 'string', 'max:160'],
        ]);

        $from = CarbonImmutable::parse($data['start'])->startOfDay();
        $to = CarbonImmutable::parse($data['end'])->startOfDay();
        if ($from->diffInDays($to) > 400) {
            $to = $from->addDays(400);
        }

        $list = collect($events->between($from, $to))
            ->when($data['types'] ?? null, fn ($c, $types) => $c->whereIn('type', $types))
            ->when($data['property'] ?? null, fn ($c, $name) => $c->where('property', $name))
            ->values();

        return response()->json($list);
    }

    /**
     * A private calendar link for this person's phone (Apple, Google or Outlook
     * calendar). Making a new one stops the old one working.
     */
    public function privateLink(Request $request): RedirectResponse
    {
        $user = $request->user();
        $preferences = $user->preferences ?? [];
        $preferences['calendar_token'] = Str::random(40);
        $user->forceFill(['preferences' => $preferences])->save();

        $this->toast('New calendar link made. Add it to your phone\'s calendar as a subscription.');

        return back();
    }
}
