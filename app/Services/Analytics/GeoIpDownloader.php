<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use RuntimeException;
use Throwable;

/**
 * Fetches DB-IP's free "IP to City Lite" database (updated monthly, CC BY 4.0)
 * so the statistics can show roughly where visitors are. Nothing about the
 * site or its visitors is sent: it's a plain file download.
 */
final class GeoIpDownloader
{
    private const URL = 'https://download.db-ip.com/free/dbip-city-lite-%s.mmdb.gz';

    /**
     * Download this month's file (or last month's, early in the month) and put it in place.
     *
     * @return array{month: string, bytes: int, path: string}
     */
    public static function download(?string $month = null): array
    {
        $target = GeoLocator::path();
        $dir = dirname($target);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Can't make the folder {$dir}.");
        }

        $months = $month ? [$month] : [CarbonImmutable::today()->format('Y-m'), CarbonImmutable::today()->subMonthNoOverflow()->format('Y-m')];
        $last = null;

        foreach ($months as $m) {
            if (! preg_match('/^\d{4}-\d{2}$/', $m)) {
                throw new RuntimeException('The month should look like 2026-12.');
            }
            $gz = $dir.DIRECTORY_SEPARATOR.'download-'.$m.'.mmdb.gz';
            $tmp = $dir.DIRECTORY_SEPARATOR.'download-'.$m.'.mmdb';

            try {
                $response = Http::timeout(280)->withUserAgent('PropertySite/1.0')->withOptions(['sink' => $gz])->get(sprintf(self::URL, $m));
                if (! $response->successful()) {
                    throw new RuntimeException("DB-IP said {$response->status()} for {$m}.");
                }

                self::gunzip($gz, $tmp);
                self::check($tmp);

                if (is_file($target)) {
                    @unlink($target);
                }
                if (! @rename($tmp, $target)) {
                    throw new RuntimeException("Can't move the file into {$target}.");
                }

                return ['month' => $m, 'bytes' => (int) filesize($target), 'path' => $target];
            } catch (Throwable $e) {
                $last = $e;
            } finally {
                @unlink($gz);
                @unlink($tmp);
            }
        }

        throw new RuntimeException('Could not download the location database: '.($last?->getMessage() ?? 'unknown problem'), 0, $last);
    }

    private static function gunzip(string $from, string $to): void
    {
        $in = @gzopen($from, 'rb');
        $out = @fopen($to, 'wb');
        if (! $in || ! $out) {
            throw new RuntimeException('Could not unpack the download.');
        }
        while (! gzeof($in)) {
            fwrite($out, (string) gzread($in, 1 << 20));
        }
        gzclose($in);
        fclose($out);
    }

    /** Make sure it really is a city database before using it. */
    private static function check(string $path): void
    {
        $reader = new Reader($path);
        $type = (string) $reader->metadata()->databaseType;
        $reader->close();

        if (! str_contains(strtolower($type), 'city')) {
            throw new RuntimeException("The download isn't a city database ({$type}).");
        }
    }
}
