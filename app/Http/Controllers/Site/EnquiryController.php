<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Enquiry;
use App\Models\Property;
use App\Services\CalendarEvents;
use App\Support\Catalog;
use App\Support\Notify;
use App\Support\Present;
use App\Support\Seo;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnquiryController extends Controller
{
    public function create(Request $request, CalendarEvents $calendar): Response
    {
        $homes = Property::query()->published()->with(['rooms', 'area'])->orderBy('sort_order')->get();
        $chosen = $homes->firstWhere('slug', $request->query('home'));
        $room = $chosen?->letsRooms() ? $chosen->rooms->firstWhere('slug', $request->query('room')) : null;
        $type = in_array($request->query('type'), array_keys(Arr::except(Catalog::ENQUIRY_TYPES, 'landlord')), true)
            ? $request->query('type')
            : ($chosen?->let_type === 'short_stay' ? 'short_stay' : ($chosen ? 'rent' : 'general'));

        return Inertia::render('site/Enquire', [
            'homes' => $homes->map(fn (Property $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'letType' => $p->let_type,
                // Short stays can be booked here now: short-stay homes, and whole homes that take them while not let by the month.
                'shortStays' => $p->openForShortStays(),
                'maxGuests' => $p->max_guests,
                'minNights' => $p->min_nights,
                'area' => $p->area?->name,
                'rooms' => $p->letsRooms() ? $p->rooms->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'availability' => Present::room($r, $p)['availability']])->values() : [],
                // Nights already taken, so guests can pick free dates (no guest details).
                'busy' => $p->takesShortStays()
                    ? collect($calendar->busyNights($p, forFeed: false))->map(fn ($e) => ['start' => $e['start'], 'end' => $e['end']])->values()
                    : [],
            ])->values(),
            // Landlords ask about their own homes on the Landlords page instead.
            'types' => collect(Catalog::ENQUIRY_TYPES)->except('landlord')->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'landlordsUrl' => setting('agency_enabled') ? route('landlords') : null,
            'initial' => [
                'type' => $type,
                'property_id' => $chosen?->id,
                'room_id' => $room?->id,
            ],
            'started' => Crypt::encryptString((string) now()->timestamp),
        ])->withViewData('seo', Seo::make('Enquire', 'Ask about a room, book a viewing or check dates for a short stay. We usually reply within a day.'));
    }

    public function store(Request $request): RedirectResponse
    {
        $landlord = $request->input('type') === 'landlord';
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(setting('agency_enabled') ? Catalog::ENQUIRY_TYPES : Arr::except(Catalog::ENQUIRY_TYPES, 'landlord')))],
            'property_id' => ['nullable', Rule::exists('properties', 'id')->where('status', 'published')->whereNull('deleted_at')],
            'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('property_id', $request->integer('property_id'))],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\-]{7,40}$/'],
            'message' => [Rule::requiredIf($request->input('type') === 'general'), 'nullable', 'string', 'max:3000'],
            'move_in_on' => ['nullable', 'date', 'after_or_equal:today', 'before:+2 years'],
            'preferred_times' => ['nullable', 'array', 'max:3'],
            'preferred_times.*.date' => ['required', 'date', 'after_or_equal:today', 'before:+3 months'],
            'preferred_times.*.part' => ['required', Rule::in(['morning', 'afternoon', 'evening'])],
            'check_in' => [Rule::requiredIf($request->input('type') === 'short_stay'), 'nullable', 'date', 'after_or_equal:today', 'before:+2 years'],
            'check_out' => [Rule::requiredIf($request->input('type') === 'short_stay'), 'nullable', 'date', 'after:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:16'],
            // A landlord's own home (the Landlords page): never its full address.
            'details' => [Rule::requiredIf($landlord), 'nullable', 'array'],
            'details.service' => [Rule::requiredIf($landlord), 'nullable', Rule::in(array_keys(Catalog::AGENCY_SERVICES))],
            'details.area' => [Rule::requiredIf($landlord), 'nullable', 'string', 'max:80'],
            'details.property_type' => ['nullable', Rule::in(array_keys(Catalog::PROPERTY_TYPES))],
            'details.bedrooms' => ['nullable', 'integer', 'min:0', 'max:12'],
            'details.situation' => ['nullable', Rule::in(array_keys(Catalog::AGENCY_SITUATIONS))],
            'details.homes' => ['nullable', 'integer', 'min:1', 'max:500'],
            'website' => ['nullable', 'max:0'],          // a hidden box only robots fill in
            'started' => ['required', 'string'],
        ], [
            'phone.regex' => 'Please use numbers only for the phone number.',
            'check_out.after' => 'The leaving date needs to be after the arrival date.',
            'details.service.required' => 'Please choose what you would like help with.',
            'details.area.required' => 'Please tell us where the home is.',
            'website.max' => 'Something went wrong. Please try again.',
        ]);

        $spam = $this->looksAutomated($data['started']);
        $data = collect($data)->except(['website', 'started'])->all();
        if ($landlord) {
            // About the landlord's own home, not one of ours.
            $data['property_id'] = $data['room_id'] = null;
            $data['details'] = array_filter(
                Arr::only($data['details'] ?? [], ['service', 'area', 'property_type', 'bedrooms', 'situation', 'homes']),
                fn ($value) => $value !== null && $value !== '',
            );
        } else {
            unset($data['details']);
        }
        $enquiry = Enquiry::query()->create($data + ['status' => $spam ? 'spam' : 'new']);

        if (! $spam) {
            $enquiry->load('property', 'room');
            $about = match (true) {
                $landlord => $enquiry->landlordHome() ?? 'their home',
                (bool) $enquiry->room => $enquiry->room->name.', '.$enquiry->property->name,
                default => $enquiry->property->name ?? 'a general question',
            };
            Activity::log('enquiry_received', ($landlord ? 'New landlord enquiry from ' : 'New enquiry from ').$enquiry->name.' about '.$about, $enquiry);

            $lines = ['From '.$enquiry->name.', about '.$about.'.'];
            foreach ($enquiry->landlordAnswers() as $answer) {
                if ($answer['label'] !== 'The home') {
                    $lines[] = $answer['label'].': '.$answer['value'].'.';
                }
            }
            if ($enquiry->type === 'short_stay' && $enquiry->check_in) {
                $lines[] = 'Dates: '.$enquiry->check_in->format('D j M').' to '.$enquiry->check_out->format('D j M Y').($enquiry->guests ? ', '.$enquiry->guests.' guests' : '').'.';
            }
            if ($enquiry->move_in_on) {
                $lines[] = 'Would like to move in from '.$enquiry->move_in_on->format('j F Y').'.';
            }
            if ($enquiry->message) {
                $lines[] = '"'.str($enquiry->message)->limit(300).'"';
            }
            $first = strtok(trim($enquiry->name), ' ') ?: 'someone';
            $text = match ($enquiry->type) {
                'viewing' => "Viewing request from {$first} for {$about}.",
                'short_stay' => "Short stay request from {$first}".($enquiry->check_in ? ': '.$enquiry->check_in->format('j M').' to '.$enquiry->check_out?->format('j M').($enquiry->guests ? ", {$enquiry->guests} guests" : '') : '').'.',
                'general' => "New question from {$first}.",
                'landlord' => ($enquiry->details['service'] ?? 'not_sure') === 'not_sure'
                    ? "Landlord enquiry from {$first} about ".($enquiry->landlordHome(false) ?? 'their home').'.'
                    : "Landlord enquiry from {$first}: ".lcfirst(Catalog::label(Catalog::AGENCY_SERVICES, $enquiry->details['service'])).' for '.($enquiry->landlordHome(false) ?? 'their home').'.',
                default => "New enquiry from {$first} about {$about}.",
            };
            Notify::admins(Catalog::label(Catalog::ENQUIRY_TYPES, $enquiry->type).': '.$enquiry->name, $lines, route('admin.enquiries.show', $enquiry), 'Read and reply',
                kind: $enquiry->type === 'short_stay' ? 'short_stay' : 'enquiry', text: $text);
        }

        return to_route('enquiries.thanks')->with('enquiry_type', $enquiry->type);
    }

    public function thanks(Request $request): Response
    {
        return Inertia::render('site/Thanks', [
            'type' => $request->session()->get('enquiry_type', 'general'),
        ])->withViewData('seo', Seo::make('Thank you', 'Thanks for getting in touch.'));
    }

    /** Sent within 3 seconds of the page loading, or with a broken timestamp: almost certainly a robot. */
    private function looksAutomated(string $started): bool
    {
        try {
            $at = (int) Crypt::decryptString($started);
        } catch (DecryptException) {
            return true;
        }

        return CarbonImmutable::createFromTimestamp($at)->diffInSeconds(now()) < 3;
    }
}
