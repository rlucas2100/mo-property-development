<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Writes events as an iCalendar (.ics) file that phones, Google Calendar,
 * Airbnb and Booking.com can subscribe to (RFC 5545).
 */
class IcsFeed
{
    /** @param iterable<array{id: string, title: string, start: string, end?: ?string, allDay?: bool, description?: ?string, url?: ?string, property?: ?string}> $events */
    public function render(string $name, iterable $events): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $stamp = CarbonImmutable::now('UTC')->format('Ymd\THis\Z');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.$this->escape((string) setting('brand_name', 'Tyrian Homes')).'//Lettings//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escape($name),
            'X-WR-TIMEZONE:Europe/London',
            'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
            'X-PUBLISHED-TTL:PT1H',
        ];

        foreach ($events as $event) {
            $allDay = $event['allDay'] ?? true;
            $start = CarbonImmutable::parse($event['start']);
            $end = ! empty($event['end']) ? CarbonImmutable::parse($event['end']) : ($allDay ? $start->addDay() : $start->addHour());

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$event['id'].'@'.$host;
            $lines[] = 'DTSTAMP:'.$stamp;
            if ($allDay) {
                $lines[] = 'DTSTART;VALUE=DATE:'.$start->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:'.$end->format('Ymd');
            } else {
                $lines[] = 'DTSTART:'.$start->utc()->format('Ymd\THis\Z');
                $lines[] = 'DTEND:'.$end->utc()->format('Ymd\THis\Z');
            }
            $lines[] = 'SUMMARY:'.$this->escape($event['title']);
            if (! empty($event['description'])) {
                $lines[] = 'DESCRIPTION:'.$this->escape($event['description']);
            }
            if (! empty($event['property'])) {
                $lines[] = 'LOCATION:'.$this->escape($event['property']);
            }
            if (! empty($event['url'])) {
                $lines[] = 'URL:'.$event['url'];
            }
            $lines[] = 'TRANSP:'.($allDay ? 'TRANSPARENT' : 'OPAQUE');
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(fn (string $line) => $this->fold($line), $lines))."\r\n";
    }

    private function escape(string $text): string
    {
        return strtr($text, ['\\' => '\\\\', ';' => '\\;', ',' => '\\,', "\r\n" => '\\n', "\n" => '\\n', "\r" => '']);
    }

    /** Lines over 75 bytes carry on after a line break and a space, without splitting a character. */
    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $out = '';
        $current = '';
        $limit = 75;
        foreach (mb_str_split($line) as $char) {
            if (strlen($current.$char) > $limit) {
                $out .= $current."\r\n ";
                $current = '';
                $limit = 74;   // the space at the start of the next line counts
            }
            $current .= $char;
        }

        return $out.$current;
    }
}
