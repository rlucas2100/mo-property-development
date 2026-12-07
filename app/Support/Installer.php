<?php

namespace App\Support;

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Keeps the database up to date without a command line (the live server has
 * none). When the list of migration files changes, the next visit runs them,
 * one request at a time, and refreshes the roles. A small file in storage
 * remembers which set has run, so normal visits don't touch the database.
 */
final class Installer
{
    public static function signature(): string
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);

        return md5(implode('|', array_map('basename', $files)));
    }

    public static function needsMigrating(): bool
    {
        return @file_get_contents(self::marker()) !== self::signature();
    }

    /** Run any new migrations. Returns false if the database can't be reached. */
    public static function migrate(): bool
    {
        $lock = @fopen(storage_path('framework/migrate.lock'), 'c');
        if ($lock === false) {
            return false;
        }

        try {
            flock($lock, LOCK_EX);          // another visit may be migrating: wait for it

            if (! self::needsMigrating()) {
                return true;
            }

            Artisan::call('migrate', ['--force' => true]);
            (new RolesSeeder)->run();
            Cache::forget('site-settings');
            file_put_contents(self::marker(), self::signature());

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function hasUsers(): bool
    {
        try {
            return User::query()->exists();
        } catch (Throwable) {
            return false;
        }
    }

    private static function marker(): string
    {
        return storage_path('framework/schema-version');
    }
}
