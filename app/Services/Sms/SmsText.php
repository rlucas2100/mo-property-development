<?php

namespace App\Services\Sms;

use Illuminate\Support\Str;

/**
 * Short, plain texts. Phones send plain letters (the GSM alphabet) 160 to a
 * text; a single emoji or curly quote switches the whole message to a format
 * with only 70, which costs two or three times as much. So texts are cleaned
 * to plain letters and kept to one text where possible.
 */
final class SmsText
{
    public const SINGLE = 160;

    public const MAX = 306;   // two texts' worth, only when a link wouldn't fit otherwise

    private const BASIC = "@£\$¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà\n";

    private const EXTENDED = '^{}\\[~]|€';   // allowed, but each counts as two

    /** A text: "Brand: message link", trimmed to fit one text if it can. */
    public static function make(string $message, ?string $url = null, ?string $brand = null): string
    {
        $prefix = $brand ? self::clean($brand).': ' : '';
        $tail = $url ? ' '.$url : '';
        $body = self::clean($message);

        $limit = self::length($prefix.$tail) + 40 <= self::SINGLE ? self::SINGLE : self::MAX;
        $room = $limit - self::length($prefix.$tail);

        if (self::length($body) > $room) {
            $body = rtrim(mb_substr($body, 0, max(0, $room - 3)), ' ,.;:-').'...';
            while ($body !== '...' && self::length($body) > $room) {
                $body = rtrim(mb_substr($body, 0, mb_strlen($body) - 4), ' ,.;:-').'...';
            }
        }

        return $prefix.$body.$tail;
    }

    /** Swap or drop anything outside the plain phone alphabet. */
    public static function clean(string $text): string
    {
        $text = strtr($text, [
            "\u{2018}" => "'", "\u{2019}" => "'", "\u{201C}" => '"', "\u{201D}" => '"',
            "\u{2013}" => '-', "\u{2014}" => '-', "\u{2026}" => '...', "\u{00A0}" => ' ',
            "\u{2022}" => '-', "\t" => ' ', "\r" => '',
        ]);

        $out = '';
        foreach (mb_str_split($text) as $char) {
            if (self::allowed($char)) {
                $out .= $char;

                continue;
            }
            $plain = Str::ascii($char);   // "ë" becomes "e", "ł" becomes "l"
            if ($plain !== '' && collect(mb_str_split($plain))->every(fn ($c) => self::allowed($c))) {
                $out .= $plain;
            }
        }

        return trim((string) preg_replace('/[ \n]+/', ' ', $out));
    }

    /** Characters as the phone network counts them. */
    public static function length(string $text): int
    {
        $length = 0;
        foreach (mb_str_split($text) as $char) {
            $length += str_contains(self::EXTENDED, $char) ? 2 : 1;
        }

        return $length;
    }

    /** How many texts the message is sent as (and charged for). */
    public static function segments(string $text): int
    {
        $length = self::length($text);

        return $length <= self::SINGLE ? 1 : (int) ceil($length / 153);
    }

    private static function allowed(string $char): bool
    {
        return str_contains(self::BASIC, $char) || str_contains(self::EXTENDED, $char);
    }
}
