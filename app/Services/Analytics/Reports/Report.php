<?php

namespace App\Services\Analytics\Reports;

use App\Services\Analytics\Period;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;

/** What every part of the dashboard shares: the dates, the chosen home and the sample data switch. */
abstract class Report
{
    public function __construct(
        protected Period $period,
        protected ?int $propertyId = null,
        protected bool $withSample = true,
    ) {}

    /** @return array<string, mixed> */
    abstract public function build(): array;

    /** Leave out the made-up sample rows when asked. */
    protected function real(Builder|QueryBuilder $query, string $column = 'is_sample'): Builder|QueryBuilder
    {
        return $this->withSample ? $query : $query->where($column, false);
    }

    /** Percentage change from before to now, or null when there was nothing before. */
    public static function change(int|float $now, int|float $before): ?float
    {
        if ($before == 0) {
            return null;
        }

        return round(($now - $before) / $before * 100, 1);
    }

    /** Share of the total, as a percentage. */
    public static function share(int|float $part, int|float $total, int $decimals = 0): float
    {
        return $total > 0 ? round($part / $total * 100, $decimals) : 0.0;
    }

    /**
     * A summary card: the figure, the figure for the period before, and the change.
     *
     * @return array<string, mixed>
     */
    protected function card(string $key, string $label, int|float|null $value, int|float|null $before, string $format = 'number', ?string $hint = null, bool $higherIsBetter = true): array
    {
        $change = $value !== null && $before !== null ? self::change($value, $before) : null;

        return [
            'key' => $key,
            'label' => $label,
            'value' => $value,
            'previous' => $before,
            'change' => $change,
            'format' => $format,
            'hint' => $hint,
            'good' => $change === null || $change == 0 ? null : (($change > 0) === $higherIsBetter),
        ];
    }

    /**
     * Put rows of [bucket key => value] onto the chart's slots, filling gaps with 0.
     *
     * @param  array<string, int|float>  $values
     * @return list<int|float>
     */
    protected function series(array $values): array
    {
        return array_map(fn ($b) => $values[$b['key']] ?? 0, $this->period->buckets());
    }
}
