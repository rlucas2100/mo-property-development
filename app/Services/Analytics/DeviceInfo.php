<?php

namespace App\Services\Analytics;

use Illuminate\Http\Request;

/**
 * The kind of device, system and browser, in broad groups only ("mobile",
 * "Android", "Chrome"). The full browser string is never stored, so this
 * can't be used to recognise anyone.
 */
final class DeviceInfo
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|headless|lighthouse|pagespeed|python|curl|wget|httpclient|okhttp|go-http|java\/|axios|node-fetch|scrapy|ahrefs|semrush|mj12|yandex|baidu|petal|bytespider|gptbot|claude|ccbot|perplexity|applebot|pingdom|uptime|monitor|statuscake|datadog|phantom|selenium|puppeteer|playwright/i';

    /** @return array{device: string, os: string, browser: string} */
    public static function from(Request $request): array
    {
        $ua = (string) $request->userAgent();
        $platform = trim((string) $request->header('Sec-CH-UA-Platform'), "\" \t");

        $os = match (true) {
            $platform !== '' && $platform !== 'Unknown' => self::platform($platform),
            str_contains($ua, 'iPad') => 'iPadOS',
            (bool) preg_match('/iPhone|iPod/', $ua) => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Other',
        };

        $device = match (true) {
            $os === 'iPadOS' || (bool) preg_match('/Tablet|Kindle|Silk|PlayBook/i', $ua) || ($os === 'Android' && ! str_contains($ua, 'Mobile') && $request->header('Sec-CH-UA-Mobile') !== '?1') => 'tablet',
            $request->header('Sec-CH-UA-Mobile') === '?1' || (bool) preg_match('/Mobi|iPhone|iPod|Windows Phone/i', $ua) => 'mobile',
            default => 'desktop',
        };

        $browser = match (true) {
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            (bool) preg_match('/Edg(?:e|A|iOS)?\//', $ua) => 'Edge',
            (bool) preg_match('/OPR\/|Opera/', $ua) => 'Opera',
            (bool) preg_match('/Firefox\/|FxiOS/', $ua) => 'Firefox',
            (bool) preg_match('/CriOS|Chrome\//', $ua) => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Other',
        };

        return ['device' => $device, 'os' => $os, 'browser' => $browser];
    }

    public static function isBot(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        return $ua === '' || (bool) preg_match(self::BOTS, $ua);
    }

    private static function platform(string $hint): string
    {
        return match (strtolower($hint)) {
            'windows' => 'Windows',
            'macos' => 'macOS',
            'ios' => 'iOS',
            'android' => 'Android',
            'chrome os', 'chromium os' => 'ChromeOS',
            'linux' => 'Linux',
            default => 'Other',
        };
    }
}
