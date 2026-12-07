<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use App\Models\Booking;
use App\Models\ConversionEvent;
use App\Models\Enquiry;
use App\Models\Tenancy;
use App\Models\Viewing;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Listens for the steps that lead to a let (an enquiry, a viewing booked, a
 * viewing done, a tenancy, a direct booking) and notes each one, so the
 * dashboard can show how many enquiries become viewings and tenancies.
 */
final class ConversionRecorder
{
    public static function listen(): void
    {
        Enquiry::created(fn (Enquiry $e) => self::safely(fn () => self::enquiry($e)));

        Viewing::created(function (Viewing $v) {
            self::safely(fn () => self::viewing($v, 'viewing_booked'));
            if ($v->status === 'done') {
                self::safely(fn () => self::viewing($v, 'viewing_done'));
            }
        });
        Viewing::updated(function (Viewing $v) {
            if ($v->wasChanged('status') && $v->status === 'done') {
                self::safely(fn () => self::viewing($v, 'viewing_done'));
            }
        });

        Tenancy::created(fn (Tenancy $t) => self::safely(fn () => self::tenancy($t)));

        Booking::created(fn (Booking $b) => self::safely(fn () => self::booking($b)));
        Booking::updated(function (Booking $b) {
            if ($b->wasChanged('status')) {
                self::safely(fn () => self::booking($b));
            }
        });
    }

    private static function enquiry(Enquiry $e): void
    {
        if ($e->status === 'spam') {
            return;
        }

        [$channel, $referrer] = self::attribution();
        $e->loadMissing(['room', 'property']);

        self::write('enquiry', $e, [
            'enquiry_type' => $e->type,
            'property_id' => $e->property_id,
            'room_id' => $e->room_id,
            'enquiry_id' => $e->id,
            'channel' => $channel,
            'referrer' => $referrer,
            'value' => $e->room?->rent_pcm ?? $e->property?->rent_pcm,
            'occurred_at' => $e->created_at ?? now(),
        ]);
    }

    private static function viewing(Viewing $v, string $stage): void
    {
        if (ConversionEvent::query()->where('stage', $stage)->where('subject_type', $v->getMorphClass())->where('subject_id', $v->id)->exists()) {
            return;
        }

        $enquiry = $v->enquiry_id ? ConversionEvent::query()->where('stage', 'enquiry')->where('enquiry_id', $v->enquiry_id)->first() : null;

        self::write($stage, $v, [
            'enquiry_type' => $enquiry?->enquiry_type,
            'property_id' => $v->property_id,
            'room_id' => $v->room_id,
            'enquiry_id' => $v->enquiry_id,
            'channel' => $enquiry?->channel,
            'referrer' => $enquiry?->referrer,
            'occurred_at' => $stage === 'viewing_done' ? ($v->starts_at?->isPast() ? $v->starts_at : now()) : ($v->created_at ?? now()),
        ]);
    }

    private static function tenancy(Tenancy $t): void
    {
        $enquiry = $t->enquiry_id ? ConversionEvent::query()->where('stage', 'enquiry')->where('enquiry_id', $t->enquiry_id)->first() : null;
        $monthly = $t->rent_frequency === 'weekly' ? (int) round($t->rent_amount * 52 / 12) : (int) $t->rent_amount;

        self::write('tenancy_started', $t, [
            'enquiry_type' => $enquiry?->enquiry_type,
            'property_id' => $t->property_id,
            'room_id' => $t->room_id,
            'enquiry_id' => $t->enquiry_id,
            'channel' => $enquiry?->channel,
            'referrer' => $enquiry?->referrer,
            'value' => $monthly,
            'occurred_at' => CarbonImmutable::parse($t->starts_on)->startOfDay(),
        ]);
    }

    private static function booking(Booking $b): void
    {
        // Direct bookings only: Airbnb's own figures cover bookings made there.
        if ($b->status !== 'confirmed' || $b->platform !== 'direct') {
            return;
        }
        if (ConversionEvent::query()->where('stage', 'booking_confirmed')->where('subject_type', $b->getMorphClass())->where('subject_id', $b->id)->exists()) {
            return;
        }

        self::write('booking_confirmed', $b, [
            'property_id' => $b->property_id,
            'value' => $b->total_amount,
            'occurred_at' => $b->created_at ?? now(),
        ]);
    }

    /** @param array<string, mixed> $values */
    private static function write(string $stage, Model $subject, array $values): void
    {
        ConversionEvent::query()->create($values + [
            'stage' => $stage,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'is_sample' => (bool) $subject->getAttribute('is_sample'),
        ]);
    }

    /**
     * Where this visitor first came from (search, SpareRoom, Instagram...), if
     * they agreed to statistics and arrived in the last 30 days.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private static function attribution(): array
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return [null, null];
        }

        $request = request();
        if (! Consent::fromRequest($request)?->analytics || ! ($code = Collector::visitorCode($request))) {
            return [null, null];
        }

        $landing = AnalyticsEvent::query()->where('visitor', $code)->where('is_landing', true)
            ->where('occurred_at', '>=', now()->subDays(30))->orderByDesc('occurred_at')->first(['channel', 'referrer']);

        return [$landing?->channel, $landing?->referrer];
    }

    private static function safely(Closure $work): void
    {
        try {
            $work();
        } catch (Throwable $e) {
            // Business figures must never stop an enquiry or a tenancy being saved.
            Log::warning('Could not record a lettings step for the statistics', ['error' => $e->getMessage()]);
        }
    }
}
