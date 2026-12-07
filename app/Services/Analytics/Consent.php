<?php

namespace App\Services\Analytics;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * A visitor's cookie choice, kept in one small cookie:
 * "{policy version}.{1 = statistics allowed, 0 = not}.{random id}".
 * When the cookie policy changes, the version changes and everyone is asked again.
 */
final class Consent
{
    public function __construct(
        public readonly string $id,
        public readonly bool $analytics,
        public readonly string $version,
    ) {}

    public static function fromRequest(Request $request): ?self
    {
        $raw = $request->cookies->get((string) config('analytics.cookies.consent'));

        if (! is_string($raw) || ! preg_match('/^(\d{4}-\d{2})\.([01])\.([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})$/', $raw, $m)) {
            return null;
        }
        if ($m[1] !== config('analytics.policy_version')) {
            return null;
        }

        return new self($m[3], $m[2] === '1', $m[1]);
    }

    public function value(): string
    {
        return $this->version.'.'.($this->analytics ? '1' : '0').'.'.$this->id;
    }

    /** The page's script reads this one, to know whether to show the banner and send statistics. */
    public function cookie(Request $request): Cookie
    {
        return self::make($request, (string) config('analytics.cookies.consent'), $this->value(), (int) config('analytics.consent_days') * 1440, httpOnly: false);
    }

    /** A first-party cookie for this site's folder only, sent with same-site requests. */
    public static function make(Request $request, string $name, string $value, int $minutes, bool $httpOnly = true): Cookie
    {
        return Cookie::create($name, $value, $minutes > 0 ? time() + $minutes * 60 : 1, self::path($request), null, $request->isSecure(), $httpOnly, false, Cookie::SAMESITE_LAX);
    }

    public static function forget(Request $request, string $name): Cookie
    {
        return self::make($request, $name, '', -1);
    }

    /** "/mohit" locally and on the live site, whichever way the folder is set up. */
    public static function path(Request $request): string
    {
        $path = rtrim($request->getBasePath(), '/').'/'.trim((string) config('app.prefix'), '/');

        return rtrim($path, '/') ?: '/';
    }
}
