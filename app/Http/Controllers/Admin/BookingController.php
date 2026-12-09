<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Property;
use App\Services\Reminders;
use App\Services\ShortLetLimit;
use App\Support\Catalog;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Short stays: Airbnb and direct bookings, and dates blocked off. */
class BookingController extends Controller
{
    public function index(Request $request, ShortLetLimit $limits): Response
    {
        $filters = $request->validate([
            'show' => ['nullable', 'in:upcoming,past,all'],
            'property' => ['nullable', 'integer'],
        ]);
        $show = $filters['show'] ?? 'upcoming';

        $bookings = Booking::query()->with('property:id,name')
            ->when($show === 'upcoming', fn ($q) => $q->where('check_out', '>=', today()->toDateString())->orderBy('check_in'))
            ->when($show === 'past', fn ($q) => $q->where('check_out', '<', today()->toDateString())->orderByDesc('check_in'))
            ->when($show === 'all', fn ($q) => $q->orderByDesc('check_in'))
            ->when($filters['property'] ?? null, fn ($q, $id) => $q->where('property_id', $id))
            ->paginate(30)->withQueryString()
            ->through(fn (Booking $b) => $this->row($b));

        return Inertia::render('admin/Bookings/Index', [
            'bookings' => $bookings,
            'filters' => ['show' => $show, 'property' => $filters['property'] ?? null],
            'homes' => $this->homes($limits),
        ]);
    }

    public function create(Request $request, ShortLetLimit $limits): Response
    {
        // From a short-stay enquiry: fill in the guest, their dates and the home they asked about.
        $enquiry = $request->integer('enquiry') ? Enquiry::query()->find($request->integer('enquiry')) : null;

        return Inertia::render('admin/Bookings/Edit', [
            'booking' => null,
            'homes' => $this->homes($limits),
            'options' => $this->options(),
            'initial' => [
                'property_id' => $request->integer('property') ?: $enquiry?->property_id
                    ?: Property::query()->takesShortStays()->whereNot('status', 'archived')->orderByRaw("CASE let_type WHEN 'short_stay' THEN 0 ELSE 1 END")->orderBy('name')->value('id'),
                'check_in' => $request->date('date')?->toDateString() ?? $enquiry?->check_in?->toDateString(),
                'check_out' => $enquiry?->check_out?->toDateString(),
                'guest_name' => $enquiry?->name,
                'guest_email' => $enquiry?->email,
                'guest_phone' => $enquiry?->phone,
                'guests' => $enquiry?->guests,
                'platform' => $enquiry ? 'direct' : null,
            ],
            'fromEnquiry' => $enquiry ? ['id' => $enquiry->id, 'name' => $enquiry->name, 'url' => route('admin.enquiries.show', $enquiry)] : null,
        ]);
    }

    public function store(Request $request, ShortLetLimit $limits, Reminders $reminders): RedirectResponse
    {
        $booking = Booking::query()->create($this->validated($request));
        $this->afterSave($booking, $limits, $reminders, 'Booking saved.');
        Activity::log('booking_added', 'Booking added at '.$booking->property->name.' from '.$booking->check_in->format('j M'), $booking);

        return to_route('admin.bookings.index');
    }

    public function edit(Booking $booking, ShortLetLimit $limits): Response
    {
        return Inertia::render('admin/Bookings/Edit', [
            'booking' => $this->row($booking->load('property')) + [
                'guest_email' => $booking->guest_email,
                'guest_phone' => $booking->guest_phone,
                'total_amount' => Money::toInput($booking->total_amount),
                'payout_amount' => Money::toInput($booking->payout_amount),
                'cleaning_fee' => Money::toInput($booking->cleaning_fee),
                'notes' => $booking->notes,
                'imported' => (bool) $booking->external_uid,
                'payments' => $booking->payments()->get()->map(fn ($p) => ['id' => $p->id, 'amount' => Money::format($p->amount), 'paidOn' => $p->paid_on->toDateString()]),
            ],
            'homes' => $this->homes($limits),
            'options' => $this->options(),
            'initial' => null,
            'fromEnquiry' => null,
        ]);
    }

    public function update(Request $request, Booking $booking, ShortLetLimit $limits, Reminders $reminders): RedirectResponse
    {
        $booking->update($this->validated($request, $booking));
        $this->afterSave($booking, $limits, $reminders, 'Booking saved.');

        return to_route('admin.bookings.index');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        if ($booking->external_uid) {
            // An imported booking would just come back on the next calendar check.
            $booking->update(['status' => 'cancelled']);
            $this->toast('Marked as cancelled. Cancel it on Airbnb too, or it may come back.');
        } else {
            $booking->delete();
            $this->toast('Booking deleted.');
        }

        return to_route('admin.bookings.index');
    }

    private function afterSave(Booking $booking, ShortLetLimit $limits, Reminders $reminders, string $message): void
    {
        try {
            $reminders->sync();   // cleaning jobs and the 90-night warning
        } catch (Throwable $e) {
            report($e);
        }

        $status = $limits->status($booking->property, (int) $booking->check_in->year);
        if ($status['applies'] && $status['level'] === 'over' && $booking->status === 'confirmed') {
            $this->toast($message.' This takes '.$booking->property->name.' to '.$status['nights'].' nights in '.$booking->check_in->year.', over London\'s 90-night limit for short lets without planning permission.', 'warning');
        } elseif ($status['applies'] && $status['level'] === 'close' && $booking->status === 'confirmed') {
            $this->toast($message.' '.$status['left'].' of the 90 short-let nights are left for '.$booking->check_in->year.'.');
        } else {
            $this->toast($message);
        }
    }

    private function validated(Request $request, ?Booking $booking = null): array
    {
        $this->pounds($request, ['total_amount', 'payout_amount', 'cleaning_fee']);
        $required = $booking ? 'sometimes' : 'required';

        $validator = validator($request->all(), [
            'property_id' => [$required, 'exists:properties,id'],
            'platform' => [$required, Rule::in(array_keys(Catalog::BOOKING_PLATFORMS))],
            'status' => [$required, Rule::in(array_keys(Catalog::BOOKING_STATUSES))],
            'guest_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'guest_email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'guest_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'guests' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:30'],
            'check_in' => [$required, 'date'],
            'check_out' => [$required, 'date', 'after:check_in'],
            'total_amount' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000000'],
            'payout_amount' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000000'],
            'cleaning_fee' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'cleaned' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ], [
            'check_out.after' => 'The check-out date must be after check-in.',
        ]);

        // Two stays can't overlap (checking out and in on the same day is fine).
        $validator->after(function (Validator $v) use ($request, $booking) {
            $propertyId = $request->input('property_id', $booking?->property_id);
            $status = $request->input('status', $booking?->status);
            $in = $request->input('check_in', $booking?->check_in?->toDateString());
            $out = $request->input('check_out', $booking?->check_out?->toDateString());
            if (! $propertyId || ! $in || ! $out || ! in_array($status, ['confirmed', 'blocked'], true) || $v->errors()->isNotEmpty()) {
                return;
            }

            $clash = Booking::query()->where('property_id', $propertyId)
                ->whereIn('status', ['confirmed', 'blocked'])
                ->when($booking, fn ($q) => $q->whereKeyNot($booking->id))
                ->where('check_in', '<', CarbonImmutable::parse($out)->toDateString())
                ->where('check_out', '>', CarbonImmutable::parse($in)->toDateString())
                ->first();
            if ($clash) {
                $who = $clash->status === 'blocked' ? 'dates blocked off' : 'a booking'.($clash->guest_name ? ' for '.$clash->guest_name : '');
                $v->errors()->add('check_in', 'These dates overlap '.$who.' ('.$clash->check_in->format('j M').' to '.$clash->check_out->format('j M').').');
            }
        });

        return $validator->validate();
    }

    private function row(Booking $b): array
    {
        $nights = $b->nights();

        return [
            'id' => $b->id,
            'property_id' => $b->property_id,
            'property' => $b->property?->name,
            'platform' => $b->platform,
            'platformLabel' => Catalog::label(Catalog::BOOKING_PLATFORMS, $b->platform),
            'status' => $b->status,
            'statusLabel' => Catalog::label(Catalog::BOOKING_STATUSES, $b->status),
            'guest_name' => $b->guest_name,
            'guests' => $b->guests,
            'check_in' => $b->check_in->toDateString(),
            'check_out' => $b->check_out->toDateString(),
            'nights' => $nights,
            'payout' => $b->payout_amount ? Money::format($b->payout_amount) : null,
            'cleaned' => $b->cleaned,
            'imported' => (bool) $b->external_uid,
            'url' => route('admin.bookings.edit', $b),
        ];
    }

    private function homes(ShortLetLimit $limits): array
    {
        return Property::query()->whereNot('status', 'archived')->with('area')
            ->orderByRaw("CASE WHEN let_type = 'short_stay' THEN 0 WHEN let_type = 'whole' AND flexible THEN 1 ELSE 2 END")->orderBy('name')->get()
            ->map(fn (Property $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'shortStay' => $p->takesShortStays(),
                'limit' => $p->takesShortStays() ? $limits->status($p) : null,
            ])->all();
    }

    private function options(): array
    {
        return [
            'platforms' => collect(Catalog::BOOKING_PLATFORMS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'statuses' => collect(Catalog::BOOKING_STATUSES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'paymentMethods' => collect(Catalog::PAYMENT_METHODS)->except('standing_order')->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ];
    }
}
