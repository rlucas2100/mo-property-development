<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On the live site, sends anyone on a plain http:// address to the https:// one.
 * Sign-in and form cookies are only accepted over https, so on an http page the
 * forms would fail with "Page expired". The address is rebuilt from APP_URL, never
 * from what the visitor sent.
 */
class RedirectToHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = (string) config('app.url');

        if ($request->isSecure() || ! app()->isProduction() || ! str_starts_with($site, 'https://')) {
            return $next($request);
        }

        // 301 for page visits; 308 keeps a form post a post.
        return redirect()->away(
            'https://'.parse_url($site, PHP_URL_HOST).$request->getRequestUri(),
            $request->isMethodSafe() ? 301 : 308,
        );
    }
}
