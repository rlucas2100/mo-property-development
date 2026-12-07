<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Issue;
use App\Models\Property;
use App\Models\Task;
use App\Models\Tenancy;
use App\Models\Viewing;
use App\Support\Catalog;
use Carbon\CarbonImmutable;

/**
 * Everything with a date, in one list: stays, viewings, repairs booked in,
 * certificates running out, people moving out and jobs due. The admin calendar
 * shows it, and the private calendar feed sends it to Mohit's phone.
 */
class CalendarEvents
{
    public const TYPES = [
        'booking' => 'Short stays',
        'viewing' => 'Viewings',
        'repair' => 'Repairs booked in',
        'certificate' => 'Certificates running out',
        'moving' => 'Moving out',
        'task' => 'Jobs to do',
    ];

    public function __construct(private ComplianceBoard $compliance) {}

    /**
     * @return list<array{id: string, type: string, title: string, start: string, end: ?string, allDay: bool, url: ?string, property: ?string, description: ?string}>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [
            ...$this->bookings($from, $to),
            ...$this->viewings($from, $to),
            ...$this->repairs($from, $to),
            ...$this->certificates($from, $to),
            ...$this->movingOut($from, $to),
            ...$this->tasks($from, $to),
        ];
    }

    /**
     * One home's busy nights, without guest details: for Airbnb or Booking.com to read
     * ($forFeed), or for the enquiry form to grey out.
     *
     * @return list<array<string, mixed>>
     */
    public function busyNights(Property $property, bool $forFeed = true): array
    {
        $events = Booking::query()
            ->where('property_id', $property->id)
            ->whereIn('status', ['confirmed', 'blocked'])
            ->whereDate('check_out', '>=', CarbonImmutable::today()->subDays(7))
            // Blocks that came from a feed are left out of the feed, so two calendars never keep each other blocked.
            ->when($forFeed, fn ($query) => $query->where(fn ($q) => $q->where('status', 'confirmed')->orWhereNull('external_uid')))
            ->get()
            ->map(fn (Booking $b) => [
                'id' => 'busy-'.$b->id,
                'type' => 'booking',
                'title' => 'Not available',
                'start' => $b->check_in->toDateString(),
                'end' => $b->check_out->toDateString(),
                'allDay' => true,
                'url' => null,
                'property' => null,
                'description' => null,
            ]);

        return $events->values()->all();
    }

    private function bookings(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Booking::query()->with('property:id,name')
            ->whereIn('status', ['confirmed', 'blocked', 'enquiry'])
            ->whereDate('check_in', '<=', $to)->whereDate('check_out', '>=', $from)
            ->get()
            ->map(function (Booking $b) {
                $who = $b->status === 'blocked' ? 'Blocked off' : ($b->guest_name ?: Catalog::label(Catalog::BOOKING_PLATFORMS, $b->platform).' guest');
                $nights = $b->nights();

                return [
                    'id' => 'booking-'.$b->id,
                    'type' => 'booking',
                    'title' => $who.', '.$b->property->name,
                    'start' => $b->check_in->toDateString(),
                    'end' => $b->check_out->toDateString(),
                    'allDay' => true,
                    'url' => route('admin.bookings.edit', $b),
                    'property' => $b->property->name,
                    'description' => trim(Catalog::label(Catalog::BOOKING_STATUSES, $b->status).', '.$nights.' '.($nights === 1 ? 'night' : 'nights').($b->guests ? ', '.$b->guests.' guests' : '')),
                ];
            })->values()->all();
    }

    private function viewings(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Viewing::query()->with(['property:id,name', 'room:id,name'])
            ->where('status', 'booked')
            ->whereBetween('starts_at', [$from->startOfDay(), $to->endOfDay()])
            ->get()
            ->map(fn (Viewing $v) => [
                'id' => 'viewing-'.$v->id,
                'type' => 'viewing',
                'title' => 'Viewing: '.$v->name.', '.($v->room ? $v->room->name.', ' : '').$v->property->name,
                'start' => $v->starts_at->toIso8601String(),
                'end' => $v->starts_at->copy()->addMinutes($v->minutes ?: 20)->toIso8601String(),
                'allDay' => false,
                'url' => route('admin.viewings.index'),
                'property' => $v->property->name,
                'description' => trim(($v->phone ? 'Phone '.$v->phone.'. ' : '').(string) $v->notes),
            ])->values()->all();
    }

    private function repairs(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Issue::query()->with(['property:id,name', 'contact:id,name,company'])
            ->whereNotNull('scheduled_for')
            ->whereIn('status', Catalog::OPEN_ISSUE_STATUSES)
            ->whereBetween('scheduled_for', [$from->startOfDay(), $to->endOfDay()])
            ->get()
            ->map(fn (Issue $i) => [
                'id' => 'repair-'.$i->id,
                'type' => 'repair',
                'title' => $i->reference.': '.$i->title.($i->property ? ' ('.$i->property->name.')' : ''),
                'start' => $i->scheduled_for->toIso8601String(),
                'end' => $i->scheduled_for->copy()->addHours(2)->toIso8601String(),
                'allDay' => false,
                'url' => route('admin.issues.show', $i),
                'property' => $i->property?->name,
                'description' => $i->contact ? 'With '.($i->contact->company ?: $i->contact->name) : null,
            ])->values()->all();
    }

    private function certificates(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $events = [];
        foreach ($this->compliance->build(Property::query()->where('status', '!=', 'archived')->get()) as $home) {
            foreach ($home['items'] as $row) {
                if (! $row['expires_on'] || $row['not_needed']) {
                    continue;
                }
                $date = CarbonImmutable::parse($row['expires_on']);
                if ($date->lessThan($from) || $date->greaterThan($to)) {
                    continue;
                }
                $events[] = [
                    'id' => 'certificate-'.$home['property']['id'].'-'.$row['type'],
                    'type' => 'certificate',
                    'title' => $row['label'].' runs out ('.$home['property']['name'].')',
                    'start' => $date->toDateString(),
                    'end' => null,
                    'allDay' => true,
                    'url' => route('admin.compliance.index'),
                    'property' => $home['property']['name'],
                    'description' => $row['short'] ?? null,
                ];
            }
        }

        return $events;
    }

    private function movingOut(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Tenancy::query()->with(['tenant:id,first_name,last_name', 'property:id,name', 'room:id,name'])
            ->whereNotNull('ends_on')
            ->whereIn('status', ['active', 'ending'])
            ->whereBetween('ends_on', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->map(fn (Tenancy $t) => [
                'id' => 'moving-'.$t->id,
                'type' => 'moving',
                'title' => 'Moving out: '.$t->tenant?->first_name.' ('.$t->placeName().')',
                'start' => $t->ends_on->toDateString(),
                'end' => null,
                'allDay' => true,
                'url' => route('admin.tenancies.show', $t),
                'property' => $t->property->name,
                'description' => 'Check the room, read the meters and agree the deposit return.',
            ])->values()->all();
    }

    private function tasks(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Task::query()->open()
            ->whereNotNull('due_on')
            ->whereBetween('due_on', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->map(fn (Task $t) => [
                'id' => 'task-'.$t->id,
                'type' => 'task',
                'title' => 'To do: '.$t->title,
                'start' => $t->due_on->toDateString(),
                'end' => null,
                'allDay' => true,
                'url' => route('admin.tasks.index'),
                'property' => null,
                'description' => $t->details,
            ])->values()->all();
    }
}
