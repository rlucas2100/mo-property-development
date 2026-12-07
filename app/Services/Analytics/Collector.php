<?php

namespace App\Services\Analytics;

use App\Jobs\RecordAnalyticsEvent;
use App\Models\Area;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Throwable;

/**
 * Turns one message from a visitor's browser ("this page was viewed", "they
 * spent 40 seconds here", "they opened the photos") into an anonymous event,
 * and hands it to the queue to be saved. Only public pages are counted, only
 * with consent, and never for staff, robots or the developer's own computer.
 */
class Collector
{
    public const TYPES = ['page_view', 'engagement', 'gallery', 'map', 'tour', 'enquiry_start'];

    public function __construct(private GeoLocator $geo) {}

    /** Statistics are switched on, in config and in Admin > Settings. */
    public static function enabled(): bool
    {
        try {
            return (bool) config('analytics.enabled') && (bool) setting('analytics_enabled', true);
        } catch (Throwable) {
            return false;
        }
    }

    /** May this browser be counted at all? (Consent, not staff, not a robot, not a developer.) */
    public static function allowed(Request $request): bool
    {
        if (! self::enabled()) {
            return false;
        }
        if (app()->environment('local', 'testing') && ! config('analytics.track_local')) {
            return false;
        }
        if ($request->cookies->has((string) config('analytics.cookies.staff'))) {
            return false;
        }
        if (in_array((string) $request->ip(), config('analytics.exclude_ips', []), true)) {
            return false;
        }
        if (DeviceInfo::isBot($request)) {
            return false;
        }

        return (bool) Consent::fromRequest($request)?->analytics;
    }

    /**
     * Record one event. Returns the cookies to send back (the visitor and visit
     * codes, refreshed), or null when nothing was recorded.
     *
     * @param  array{referrer?: ?string, seconds?: mixed}  $extra
     * @return list<Cookie>|null
     */
    public function record(Request $request, string $type, string $url, array $extra = []): ?array
    {
        if (! in_array($type, self::TYPES, true)) {
            return null;
        }

        $target = $this->resolve($request, $url);
        if (! $target) {
            return null;
        }

        [$visitor, $session, $newVisit, $cookies] = $this->identity($request);

        $event = [
            'type' => $type,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'path' => $target['path'],
            'route_name' => $target['route'],
            'property_id' => $target['property_id'],
            'room_id' => $target['room_id'],
            'area_id' => $target['area_id'],
            'visitor' => $visitor,
            'session' => $session,
            'is_landing' => $type === 'page_view' && $newVisit,
            'channel' => null,
            'referrer' => null,
            'utm_source' => null,
            'utm_medium' => null,
            'utm_campaign' => null,
            'value' => null,
            'is_sample' => false,
        ] + DeviceInfo::from($request) + $this->geo->locate($request->ip());

        if ($type === 'page_view') {
            if ($newVisit) {
                $utm = $target['utm'];
                $traffic = Traffic::classify($extra['referrer'] ?? null, $request->getHost(), $utm);
                $event = array_merge($event, $utm, $traffic);
            } else {
                $event['channel'] = 'internal';
            }
        }

        if ($type === 'engagement') {
            $seconds = (int) ($extra['seconds'] ?? 0);
            if ($seconds < 1) {
                return $cookies;
            }
            $event['value'] = min($seconds, 1800);   // over half an hour on one page counts as half an hour
        }

        RecordAnalyticsEvent::dispatch($event)->onConnection(config('analytics.queue'));

        return $cookies;
    }

    /** A one-way code: the same random cookie always gives the same code, but the code can't be turned back. */
    public static function hash(string $value): string
    {
        return substr(hash_hmac('sha256', $value, (string) config('app.key')), 0, 32);
    }

    /** The current visitor's code, if they have agreed to statistics and have one. */
    public static function visitorCode(Request $request): ?string
    {
        $raw = $request->cookies->get((string) config('analytics.cookies.visitor'));

        return is_string($raw) && preg_match('/^[A-Za-z0-9]{32}$/', $raw) ? self::hash($raw) : null;
    }

    /**
     * Which of our pages the address is, and which home, room or area it shows.
     * Anything that isn't a public page is ignored.
     *
     * @return array{path: string, route: string, property_id: ?int, room_id: ?int, area_id: ?int, utm: array<string, ?string>}|null
     */
    private function resolve(Request $request, string $url): ?array
    {
        $parts = parse_url($url);
        if ($parts === false || (isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) !== 0)) {
            return null;     // only our own pages
        }

        $shown = SitePages::path((string) ($parts['path'] ?? '/'));
        if (strlen($shown) > 255 || str_contains($shown, '..')) {
            return null;
        }

        $match = self::route($request, $shown);
        if (! $match) {
            return null;
        }
        [$name, $params] = $match;

        parse_str((string) ($parts['query'] ?? ''), $query);

        // The enquiry form says which home and room it is about in the address (?home=...&room=...).
        if ($name === 'enquiries.create') {
            $params['property'] = is_string($query['home'] ?? null) ? $query['home'] : null;
            $params['room'] = is_string($query['room'] ?? null) ? $query['room'] : null;
        }

        $propertyId = isset($params['property']) && is_string($params['property'])
            ? Property::query()->where('slug', $params['property'])->value('id')
            : null;
        $roomId = $propertyId && isset($params['room']) && is_string($params['room'])
            ? Room::query()->where('property_id', $propertyId)->where('slug', $params['room'])->value('id')
            : null;
        $areaId = isset($params['area']) && is_string($params['area'])
            ? Area::query()->where('slug', $params['area'])->value('id')
            : null;

        $utm = [];
        foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $key) {
            $value = isset($query[$key]) && is_string($query[$key]) ? trim($query[$key]) : '';
            $utm[$key] = $value !== '' ? mb_substr(strtolower($value), 0, 60) : null;
        }

        return [
            'path' => $shown,              // as the visitor saw it, e.g. /mohit/homes/junction-flat
            'route' => mb_substr($name, 0, 60),
            'property_id' => $propertyId,
            'room_id' => $roomId,
            'area_id' => $areaId,
            'utm' => $utm,
        ];
    }

    /**
     * Which public page an address is: its route name and the slugs in it.
     * Anything else (admin, tenant links, payments, sign-in) gives null.
     *
     * @return array{0: string, 1: array<string, mixed>}|null
     */
    public static function route(Request $request, string $path): ?array
    {
        // On the live site the app lives in a folder (/mohit) that the routes don't include.
        $base = $request->getBasePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }

        try {
            $route = app('router')->getRoutes()->match(Request::create($path, 'GET'));
        } catch (Throwable) {
            return null;
        }

        $name = (string) $route->getName();
        if (! in_array($name, config('analytics.public_routes', []), true)) {
            return null;
        }

        return [$name, $route->parameters()];
    }

    /** @return array{0: string, 1: string, 2: bool, 3: list<Cookie>} */
    private function identity(Request $request): array
    {
        $names = config('analytics.cookies');

        $vid = $request->cookies->get($names['visitor']);
        if (! is_string($vid) || ! preg_match('/^[A-Za-z0-9]{32}$/', $vid)) {
            $vid = Str::random(32);
        }

        $sid = $request->cookies->get($names['session']);
        $newVisit = ! is_string($sid) || ! preg_match('/^[A-Za-z0-9]{32}$/', $sid);
        if ($newVisit) {
            $sid = Str::random(32);
        }

        return [
            self::hash($vid),
            self::hash($sid),
            $newVisit,
            [
                Consent::make($request, $names['visitor'], $vid, (int) config('analytics.visitor_days') * 1440),
                Consent::make($request, $names['session'], $sid, (int) config('analytics.session_minutes')),
            ],
        ];
    }
}
