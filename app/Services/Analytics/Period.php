<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

/**
 * The dates the dashboard is looking at, the same length of time just before
 * (for "up 12%" comparisons), and how to split it up for charts.
 */
final class Period
{
    public const PRESETS = [
        'day' => 'Today',
        'week' => 'Last 7 days',
        'month' => 'Last 30 days',
        'quarter' => 'Last 3 months',
        'year' => 'Last 12 months',
        'custom' => 'Choose dates',
    ];

    private function __construct(
        public readonly string $preset,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $preset = array_key_exists((string) $request->query('range'), self::PRESETS) ? (string) $request->query('range') : 'month';

        if ($preset === 'custom') {
            $from = self::date($request->query('from'));
            $to = self::date($request->query('to'));
            if ($from && $to) {
                [$from, $to] = $from->gt($to) ? [$to, $from] : [$from, $to];
                $to = $to->min(CarbonImmutable::today());
                $from = $from->max($to->subYears(5))->min($to);

                return new self('custom', $from, $to);
            }
            $preset = 'month';
        }

        return self::preset($preset);
    }

    public static function preset(string $preset): self
    {
        $today = CarbonImmutable::today();

        return match ($preset) {
            'day' => new self('day', $today, $today),
            'week' => new self('week', $today->subDays(6), $today),
            'quarter' => new self('quarter', $today->subMonthsNoOverflow(3)->addDay(), $today),
            'year' => new self('year', $today->subYear()->addDay(), $today),
            default => new self('month', $today->subDays(29), $today),
        };
    }

    public static function between(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self('custom', $from->startOfDay(), $to->startOfDay());
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** The same number of days, just before. */
    public function previous(): self
    {
        $to = $this->from->subDay();

        return new self($this->preset, $to->subDays($this->days() - 1), $to);
    }

    /** Hours for one day, days up to three months, then weeks, then months. */
    public function unit(): string
    {
        return match (true) {
            $this->days() === 1 => 'hour',
            $this->days() <= 93 => 'day',
            $this->days() <= 200 => 'week',
            default => 'month',
        };
    }

    /**
     * The chart's slots, each with a key matching bucketKey() and a label.
     *
     * @return list<array{key: string, label: string, long: string}>
     */
    public function buckets(): array
    {
        $unit = $this->unit();
        if ($unit === 'hour') {
            return array_map(fn ($h) => [
                'key' => sprintf('%02d', $h),
                'label' => self::hourLabel($h),
                'long' => self::hourLabel($h).' to '.self::hourLabel(($h + 1) % 24),
            ], range(0, 23));
        }

        $buckets = [];
        $seen = [];
        foreach (CarbonPeriod::create($this->from, $this->to) as $day) {
            $day = CarbonImmutable::instance($day);
            $key = $this->bucketKey($day);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $buckets[] = match ($unit) {
                'day' => ['key' => $key, 'label' => $day->format('j M'), 'long' => $day->format('l j F Y')],
                'week' => ['key' => $key, 'label' => $day->startOfWeek()->max($this->from)->format('j M'), 'long' => 'Week starting '.$day->startOfWeek()->format('j F Y')],
                default => ['key' => $key, 'label' => $day->format('M y'), 'long' => $day->format('F Y')],
            };
        }

        return $this->markPartBuckets($buckets, $unit);
    }

    /**
     * Say when the first or last month (or the last week) is only partly
     * inside the dates, so a month that has only just started doesn't look
     * like a sudden fall: "1 to 7 December 2026".
     *
     * @param  list<array{key: string, label: string, long: string}>  $buckets
     * @return list<array{key: string, label: string, long: string}>
     */
    private function markPartBuckets(array $buckets, string $unit): array
    {
        if ($buckets === [] || ! in_array($unit, ['week', 'month'], true)) {
            return $buckets;
        }

        $last = array_key_last($buckets);
        $end = $unit === 'month' ? $this->to->endOfMonth() : $this->to->endOfWeek();
        if ($this->to->lt($end->startOfDay())) {
            $buckets[$last]['long'] = $unit === 'month'
                ? $this->to->startOfMonth()->max($this->from)->format('j').' to '.$this->to->format('j F Y')
                : $buckets[$last]['long'].' (so far)';
        }

        if ($unit === 'month' && $this->from->day > 1 && $last > 0) {
            $buckets[0]['long'] = $this->from->format('j').' to '.$this->from->endOfMonth()->format('j F Y');
        }

        return $buckets;
    }

    /** Which chart slot a day falls in. */
    public function bucketKey(CarbonImmutable $day): string
    {
        return match ($this->unit()) {
            'week' => $day->startOfWeek()->toDateString(),
            'month' => $day->format('Y-m'),
            default => $day->toDateString(),
        };
    }

    /** "the previous 30 days", for sentences. */
    public function comparisonLabel(): string
    {
        return match ($this->preset) {
            'day' => 'yesterday',
            'week' => 'the 7 days before',
            'month' => 'the 30 days before',
            'quarter' => 'the 3 months before',
            'year' => 'the 12 months before',
            default => 'the '.$this->days().' days before',
        };
    }

    public function label(): string
    {
        if ($this->preset !== 'custom') {
            return self::PRESETS[$this->preset];
        }

        return $this->from->format('j M Y').' to '.$this->to->format('j M Y');
    }

    /** Dates for the database: [first day, last day]. */
    public function dates(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    /** Times for the database: [start of first day, end of last day]. */
    public function times(): array
    {
        return [$this->from->startOfDay()->format('Y-m-d H:i:s'), $this->to->endOfDay()->format('Y-m-d H:i:s')];
    }

    public function key(): string
    {
        return $this->preset.':'.$this->from->toDateString().':'.$this->to->toDateString();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'range' => $this->preset,
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'label' => $this->label(),
            'long' => $this->from->format('j F Y').($this->days() > 1 ? ' to '.$this->to->format('j F Y') : ''),
            'days' => $this->days(),
            'unit' => $this->unit(),
            'comparedWith' => $this->comparisonLabel(),
        ];
    }

    public static function hourLabel(int $hour): string
    {
        return match (true) {
            $hour === 0 => 'midnight',
            $hour === 12 => 'midday',
            $hour < 12 => $hour.'am',
            default => ($hour - 12).'pm',
        };
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
