<?php

namespace App\Http\Middleware;

use App\Services\Analytics\Collector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The gate in front of the statistics address. A message is only let through
 * when it comes from one of our own pages, the visitor has agreed to
 * statistics, and they aren't staff, a robot or the developer. Anything else
 * gets a quiet "OK" and is ignored, so a page never shows an error because of
 * statistics.
 */
class CollectAnalytics
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if (! $this->sameSite($request) || ! Collector::allowed($request)) {
                return response()->noContent();
            }

            return $next($request);
        } catch (Throwable $e) {
            report($e);

            return response()->noContent();
        }
    }

    private function sameSite(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null) {
            return $site === 'same-origin';
        }

        $origin = $request->headers->get('Origin') ?: $request->headers->get('Referer');

        return $origin !== null && strtolower((string) parse_url($origin, PHP_URL_HOST)) === strtolower($request->getHost());
    }
}
