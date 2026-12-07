<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * UK tax years run from 6 April to 5 April. Making Tax Digital splits each
 * one into four quarters, with an update due by the 7th of the month after
 * each quarter ends.
 */
final class TaxYear
{
    public function __construct(public readonly int $startYear) {}

    public static function containing(?CarbonImmutable $date = null): self
    {
        $date ??= CarbonImmutable::today();

        return new self($date->lt(CarbonImmutable::create($date->year, 4, 6)) ? $date->year - 1 : $date->year);
    }

    public static function fromLabel(?string $label): ?self
    {
        // "2026-27"
        if ($label && preg_match('/^(20\d{2})-\d{2}$/', $label, $m)) {
            return new self((int) $m[1]);
        }

        return null;
    }

    public function start(): CarbonImmutable
    {
        return CarbonImmutable::create($this->startYear, 4, 6)->startOfDay();
    }

    public function end(): CarbonImmutable
    {
        return CarbonImmutable::create($this->startYear + 1, 4, 5)->startOfDay();
    }

    /** "2026-27" */
    public function label(): string
    {
        return $this->startYear.'-'.substr((string) ($this->startYear + 1), 2);
    }

    /** "6 April 2026 to 5 April 2027" */
    public function longLabel(): string
    {
        return $this->start()->format('j F Y').' to '.$this->end()->format('j F Y');
    }

    /** The Self Assessment return for this year is due by 31 January after it ends. */
    public function returnDue(): CarbonImmutable
    {
        return CarbonImmutable::create($this->startYear + 2, 1, 31);
    }

    /** @return list<array{number: int, start: CarbonImmutable, end: CarbonImmutable, due: CarbonImmutable}> */
    public function quarters(): array
    {
        $y = $this->startYear;

        return [
            ['number' => 1, 'start' => CarbonImmutable::create($y, 4, 6), 'end' => CarbonImmutable::create($y, 7, 5), 'due' => CarbonImmutable::create($y, 8, 7)],
            ['number' => 2, 'start' => CarbonImmutable::create($y, 7, 6), 'end' => CarbonImmutable::create($y, 10, 5), 'due' => CarbonImmutable::create($y, 11, 7)],
            ['number' => 3, 'start' => CarbonImmutable::create($y, 10, 6), 'end' => CarbonImmutable::create($y + 1, 1, 5), 'due' => CarbonImmutable::create($y + 1, 2, 7)],
            ['number' => 4, 'start' => CarbonImmutable::create($y + 1, 1, 6), 'end' => CarbonImmutable::create($y + 1, 4, 5), 'due' => CarbonImmutable::create($y + 1, 5, 7)],
        ];
    }

    public function previous(): self
    {
        return new self($this->startYear - 1);
    }
}
