<?php

namespace App\Support;

final class Geo
{
    /** Straight-line distance in metres (haversine). */
    public static function metres(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /**
     * Rough walking time: streets add about a third to the straight line,
     * and people walk about 80 metres a minute.
     */
    public static function walkMinutes(int $metres): int
    {
        return max(1, (int) round($metres * 1.3 / 80));
    }

    /** "450 m" or "1.2 miles". */
    public static function label(int $metres): string
    {
        if ($metres < 1000) {
            return (int) (round($metres / 10) * 10).' m';
        }

        $miles = $metres / 1609.344;

        return ($miles < 10 ? number_format($miles, 1) : (string) round($miles)).' miles';
    }

    /** Links to open a point in the common map apps. */
    public static function links(float $lat, float $lng, string $name = ''): array
    {
        $ll = rtrim(rtrim(number_format($lat, 6, '.', ''), '0'), '.').','.rtrim(rtrim(number_format($lng, 6, '.', ''), '0'), '.');

        return [
            'google' => 'https://www.google.com/maps/search/?api=1&query='.$ll,
            'directions' => 'https://www.google.com/maps/dir/?api=1&destination='.$ll,
            'apple' => 'https://maps.apple.com/?ll='.$ll.'&q='.rawurlencode($name !== '' ? $name : $ll),
            'osm' => 'https://www.openstreetmap.org/?mlat='.$lat.'&mlon='.$lng.'#map=17/'.$lat.'/'.$lng,
            'coords' => $ll,
            'dms' => self::dms($lat, $lng),
        ];
    }

    /** 51.4643, -0.1705 -> "51°27′51″N 0°10′14″W" */
    public static function dms(float $lat, float $lng): string
    {
        $part = function (float $value, string $pos, string $neg): string {
            $abs = abs($value);
            $d = (int) floor($abs);
            $m = (int) floor(($abs - $d) * 60);
            $s = (int) round((($abs - $d) * 60 - $m) * 60);
            if ($s === 60) {
                $s = 0;
                $m++;
            }

            return $d.'°'.$m.'′'.$s.'″'.($value >= 0 ? $pos : $neg);
        };

        return $part($lat, 'N', 'S').' '.$part($lng, 'E', 'W');
    }
}
