<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every page, sent from PHP so they work on shared hosting:
 * a content security policy with a fresh nonce for our own scripts, no framing by
 * other sites, and "noindex" on private pages (and on everything while the site
 * is still being approved).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        // The policy is for pages. Files (PDFs, photos, calendars, spreadsheets) are
        // sent with their own type, and a page policy can stop a PDF from showing.
        $type = (string) $headers->get('Content-Type');
        if (! $headers->has('Content-Security-Policy') && ($type === '' || str_contains($type, 'text/html'))) {
            $headers->set('Content-Security-Policy', $this->policy($request));
        }
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        // The microphone is for dictating notes; the camera for photos of repairs.
        $headers->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=(), payment=(self), usb=(), browsing-topics=()');

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (config('site.noindex') || $this->isPrivate($request)) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function isPrivate(Request $request): bool
    {
        $prefix = trim((string) config('app.prefix'), '/');
        $path = trim(substr($request->path(), strlen($prefix)), '/');

        foreach (['admin', 'login', 'forgot-password', 'reset-password', 'two-factor-challenge', 'user', 'my-home', 'cron', 'calendar', 'pay'] as $private) {
            if ($path === $private || str_starts_with($path, $private.'/')) {
                return true;
            }
        }

        return false;
    }

    private function policy(Request $request): string
    {
        $nonce = Vite::cspNonce();
        $dev = [];

        // While "npm run dev" is running, scripts come from the Vite server.
        if (Vite::isRunningHot()) {
            $hot = rtrim((string) file_get_contents(public_path('hot')));
            $ws = preg_replace('#^http#', 'ws', $hot);
            $dev = [$hot, $ws];
        }

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-{$nonce}'", ...$dev],
            // Vue, Leaflet and the calendar set styles from script; styles can't run code.
            'style-src' => ["'self'", "'unsafe-inline'", ...$dev],
            'img-src' => ["'self'", 'data:', 'blob:', ...config('site.tile_sources')],
            'font-src' => ["'self'", 'data:', ...$dev],
            'connect-src' => ["'self'", ...$dev],
            'frame-src' => ["'self'", ...config('site.frame_sources'), 'https://checkout.stripe.com'],
            'media-src' => ["'self'", 'blob:'],
            'worker-src' => ["'self'"],
            'manifest-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'", 'https://checkout.stripe.com'],
            'frame-ancestors' => ["'self'"],
        ];

        $policy = collect($directives)->map(fn (array $sources, string $name) => $name.' '.implode(' ', array_unique($sources)))->implode('; ');

        return $request->isSecure() ? $policy.'; upgrade-insecure-requests' : $policy;
    }
}
