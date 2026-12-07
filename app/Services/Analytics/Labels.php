<?php

namespace App\Services\Analytics;

use Locale;

/** Plain names for the codes kept in the statistics. */
final class Labels
{
    public const DEVICES = ['mobile' => 'Phone', 'tablet' => 'Tablet', 'desktop' => 'Computer'];

    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    private const COUNTRIES = [
        'GB' => 'United Kingdom', 'IE' => 'Ireland', 'IN' => 'India', 'US' => 'United States', 'CA' => 'Canada',
        'AU' => 'Australia', 'FR' => 'France', 'DE' => 'Germany', 'ES' => 'Spain', 'IT' => 'Italy', 'PT' => 'Portugal',
        'PL' => 'Poland', 'NL' => 'Netherlands', 'RO' => 'Romania', 'NG' => 'Nigeria', 'PK' => 'Pakistan',
        'AE' => 'United Arab Emirates', 'CN' => 'China', 'HK' => 'Hong Kong', 'SG' => 'Singapore', 'ZA' => 'South Africa',
    ];

    public static function country(?string $code): string
    {
        if (! $code) {
            return 'Not known';
        }
        if (class_exists(Locale::class)) {
            $name = Locale::getDisplayRegion('-'.$code, 'en');
            if ($name && $name !== $code) {
                return $name;
            }
        }

        return self::COUNTRIES[$code] ?? $code;
    }

    public static function device(?string $key): string
    {
        return self::DEVICES[$key] ?? 'Not known';
    }

    /** "GB|England|Guildford" -> "Guildford, England". */
    public static function place(string $key): string
    {
        $parts = array_values(array_filter(explode('|', $key), fn ($p) => $p !== ''));
        if ($parts === []) {
            return 'Not known';
        }
        if (count($parts) === 1) {
            return self::country($parts[0]);
        }
        $country = array_shift($parts);
        $parts = array_reverse(array_unique($parts));
        if ($country !== 'GB') {
            $parts[] = self::country($country);
        }

        return implode(', ', array_unique($parts));
    }

    /** 95 -> "1 min 35 sec". */
    public static function duration(int|float $seconds): string
    {
        $seconds = (int) round($seconds);
        if ($seconds < 60) {
            return $seconds.' sec';
        }
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        return $minutes.' min'.($rest ? ' '.$rest.' sec' : '');
    }

    /** 1234 -> "1,234"; 12.345 -> "12.3". */
    public static function number(int|float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals);
    }

    public static function percent(?float $value, int $decimals = 0): string
    {
        return $value === null ? 'not known' : number_format($value, $decimals).'%';
    }
}
