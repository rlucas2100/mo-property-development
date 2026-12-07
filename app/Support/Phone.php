<?php

namespace App\Support;

/** Phone numbers as people type them, and in the +44 form that text message services need. */
final class Phone
{
    /**
     * "07700 900123", "+44 (0)7700 900123" or "447700900123" become "+447700900123".
     * Null when it can't be a phone number.
     */
    public static function e164(?string $number): ?string
    {
        $number = str_replace('(0)', '', (string) $number);
        $digits = preg_replace('/[^\d+]/', '', $number) ?? '';

        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = '+'.substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '+44'.substr($digits, 1);   // a UK number written the usual way
        } elseif (! str_starts_with($digits, '+')) {
            $digits = '+'.$digits;
        }

        return preg_match('/^\+[1-9]\d{7,14}$/', $digits) ? $digits : null;
    }

    public static function isUkMobile(?string $e164): bool
    {
        return (bool) preg_match('/^\+447\d{9}$/', (string) $e164);
    }

    /** "+447700900123" is shown as "07700 900123"; other countries as they are. */
    public static function display(?string $e164): string
    {
        if (preg_match('/^\+44(7\d{3})(\d{6})$/', (string) $e164, $m)) {
            return '0'.$m[1].' '.$m[2];
        }

        return (string) $e164;
    }

    /** "ending 123", for lists where the whole number isn't needed. */
    public static function ending(?string $e164): string
    {
        return 'ending '.substr((string) $e164, -3);
    }
}
