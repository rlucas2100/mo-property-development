<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Money is stored as whole pence (integers) everywhere, so sums never drift.
 */
final class Money
{
    public static function format(?int $pence, bool $showPence = true): string
    {
        if ($pence === null) {
            return '';
        }

        $sign = $pence < 0 ? '-' : '';
        $pounds = abs($pence) / 100;

        return $sign.'£'.number_format($pounds, $showPence && abs($pence) % 100 !== 0 ? 2 : 0);
    }

    /** "1,250.50", "£800", "800" -> pence. Null for anything that isn't a sum of money. */
    public static function parse(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value)) {
            return $value * 100;
        }

        $clean = str_replace([',', '£', ' '], '', (string) $value);
        if (! preg_match('/^-?\d+(\.\d{1,2})?$/', $clean)) {
            return null;
        }

        return (int) round(((float) $clean) * 100);
    }

    /**
     * Forms send money in pounds, as typed ("800", "1,250.50", "£95"). Turn
     * those fields of the request into whole pence before validating, so the
     * rules and the database only ever see pence.
     *
     * @param  list<string>  $fields
     */
    public static function fromRequest(Request $request, array $fields): void
    {
        $errors = [];

        foreach ($fields as $field) {
            if (! $request->exists($field)) {
                continue;
            }
            $value = $request->input($field);
            if ($value === null || $value === '') {
                $request->merge([$field => null]);

                continue;
            }
            $pence = is_array($value) ? null : self::parse(is_numeric($value) ? (string) $value : $value);
            if ($pence === null) {
                $errors[$field] = 'Please enter an amount in pounds, like 800 or 800.50.';

                continue;
            }
            $request->merge([$field => $pence]);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Pence as a plain number of pounds for a form field: 80000 -> "800", 80050 -> "800.50". */
    public static function toInput(?int $pence): ?string
    {
        if ($pence === null) {
            return null;
        }

        return $pence % 100 === 0 ? (string) intdiv($pence, 100) : number_format($pence / 100, 2, '.', '');
    }
}
