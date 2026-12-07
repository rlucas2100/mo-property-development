<?php

namespace App\Console\Commands;

use App\Services\Analytics\GeoIpDownloader;
use Illuminate\Console\Command;
use Throwable;

/** php artisan analytics:geoip — fetch the free DB-IP city database for the visitor statistics. */
class UpdateGeoIp extends Command
{
    protected $signature = 'analytics:geoip {--month= : Which month\'s file, like 2026-12 (default: the latest)}';

    protected $description = 'Download DB-IP\'s free city database, used to show roughly where visitors are';

    public function handle(): int
    {
        $this->info('Downloading the DB-IP City Lite database (about 60 MB)...');

        try {
            $result = GeoIpDownloader::download($this->option('month') ?: null);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Done: %s, %.0f MB, saved to %s', $result['month'], $result['bytes'] / 1048576, $result['path']));
        $this->line('Please keep the credit "IP geolocation by DB-IP" on the Credits page (it is there already).');

        return self::SUCCESS;
    }
}
