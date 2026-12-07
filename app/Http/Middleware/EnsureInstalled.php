<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs before sessions start (they live in the database): brings the database
 * up to date after an upload, and shows a plain message if it can't be reached.
 */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() || ! Installer::needsMigrating()) {
            return $next($request);
        }

        if (! Installer::migrate()) {
            return response(
                '<!DOCTYPE html><html lang="en-GB"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                .'<title>Nearly there</title><body style="font:18px/1.6 Verdana,sans-serif;max-width:36rem;margin:4rem auto;padding:0 1rem;color:#1f1530">'
                .'<h1 style="font-size:1.5rem">The site can\'t reach its database yet</h1>'
                .'<p>Check the <code>DB_</code> lines in the <code>.env</code> file on the server match the database made in the hosting control panel, then reload this page.</p>'
                .'<p>The full error is in the newest file in <code>storage/logs</code>.</p></body></html>',
                503,
                ['Retry-After' => '60'],
            );
        }

        return $next($request);
    }
}
