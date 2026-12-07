<?php

use App\Support\Money;
use App\Support\Settings;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('money')) {
    function money(?int $pence, bool $showPence = true): string
    {
        return Money::format($pence, $showPence);
    }
}
