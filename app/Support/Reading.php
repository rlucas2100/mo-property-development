<?php

namespace App\Support;

/**
 * Reading settings for people who find dense text hard, such as people with dyslexia.
 * Stored per person in users.preferences['reading']; visitors keep theirs in
 * the browser (localStorage) and the same CSS classes apply.
 */
final class Reading
{
    public const FONTS = ['lexend', 'atkinson', 'system'];

    public const SIZES = ['normal', 'large', 'larger', 'largest'];

    public const SPACING = ['normal', 'wide'];

    public const DEFAULTS = [
        'font' => 'lexend',
        'size' => 'normal',
        'spacing' => 'normal',
        'tint' => false,          // a soft cream page instead of white, to cut glare
        'motion' => 'auto',       // auto | reduce
        'voice' => null,          // a speechSynthesis voice name, or null for the best en-GB one
        'rate' => 1.0,            // read-aloud speed
        'summaries_first' => true,
    ];

    public static function normalise(array $values): array
    {
        $out = self::DEFAULTS;

        if (in_array($values['font'] ?? null, self::FONTS, true)) {
            $out['font'] = $values['font'];
        }
        if (in_array($values['size'] ?? null, self::SIZES, true)) {
            $out['size'] = $values['size'];
        }
        if (in_array($values['spacing'] ?? null, self::SPACING, true)) {
            $out['spacing'] = $values['spacing'];
        }
        if (array_key_exists('tint', $values)) {
            $out['tint'] = (bool) $values['tint'];
        }
        if (in_array($values['motion'] ?? null, ['auto', 'reduce'], true)) {
            $out['motion'] = $values['motion'];
        }
        if (isset($values['voice']) && is_string($values['voice']) && strlen($values['voice']) <= 120) {
            $out['voice'] = $values['voice'];
        }
        if (isset($values['rate']) && is_numeric($values['rate'])) {
            $out['rate'] = max(0.6, min(1.6, round((float) $values['rate'], 2)));
        }
        if (array_key_exists('summaries_first', $values)) {
            $out['summaries_first'] = (bool) $values['summaries_first'];
        }

        return $out;
    }
}
