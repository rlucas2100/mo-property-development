<?php

namespace App\Services\Analytics;

use MaxMind\Db\Reader;
use Throwable;

/**
 * Roughly where a visitor is (country, region, town), looked up from their
 * IP address in memory using DB-IP's free database. The address itself is
 * never stored, and the town's position is rounded to about 10 km.
 *
 * IP Geolocation by DB-IP (https://db-ip.com), licensed under CC BY 4.0.
 */
class GeoLocator
{
    private ?Reader $reader = null;

    private bool $opened = false;

    public static function path(): string
    {
        return (string) config('analytics.geoip_path');
    }

    public static function available(): bool
    {
        return is_file(self::path()) && is_readable(self::path());
    }

    /** @return array{country: ?string, region: ?string, city: ?string, lat: ?float, lng: ?float} */
    public function locate(?string $ip): array
    {
        $empty = ['country' => null, 'region' => null, 'city' => null, 'lat' => null, 'lng' => null];

        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $empty;
        }

        try {
            $record = $this->reader()?->get($ip);
            if (! is_array($record)) {
                return $empty;
            }

            $lat = $record['location']['latitude'] ?? null;
            $lng = $record['location']['longitude'] ?? null;
            $country = $record['country']['iso_code'] ?? null;

            return [
                'country' => is_string($country) ? strtoupper(substr($country, 0, 2)) : null,
                'region' => self::text($record['subdivisions'][0]['names']['en'] ?? null),
                'city' => self::text($record['city']['names']['en'] ?? null),
                'lat' => is_numeric($lat) ? round((float) $lat, 1) : null,
                'lng' => is_numeric($lng) ? round((float) $lng, 1) : null,
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    private function reader(): ?Reader
    {
        if (! $this->opened) {
            $this->opened = true;
            try {
                $this->reader = self::available() ? new Reader(self::path()) : null;
            } catch (Throwable $e) {
                report($e);
                $this->reader = null;
            }
        }

        return $this->reader;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? mb_substr($value, 0, 80) : null;
    }
}
