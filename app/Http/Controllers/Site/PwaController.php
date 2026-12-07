<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * The installable app: "Add to Home Screen" on a phone opens the admin like an
 * app. The service worker keeps the app's own files for speed and shows a
 * friendly page when there is no signal. It never stores tenants' details.
 */
class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $brand = (string) setting('brand_name');
        $scope = rtrim(route('home'), '/').'/';

        return response()->json([
            'id' => $scope,
            'name' => $brand,
            'short_name' => strtok($brand, ' ') ?: $brand,
            'description' => setting('brand_tagline'),
            'lang' => 'en-GB',
            'start_url' => route('admin.dashboard').'?app=1',
            'scope' => $scope,
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#2a0e3a',
            'theme_color' => '#3b1550',
            'icons' => [
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('icons/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => 'Add a message', 'short_name' => 'New message', 'url' => route('admin.messages.create')],
                ['name' => 'Messages', 'url' => route('admin.messages.index')],
                ['name' => 'Repairs', 'url' => route('admin.issues.index')],
                ['name' => 'Calendar', 'url' => route('admin.calendar')],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function serviceWorker(): Response
    {
        $manifest = public_path('build/manifest.json');
        $version = substr(md5((string) (is_file($manifest) ? filemtime($manifest) : 'dev').config('app.prefix')), 0, 10);

        $script = view('pwa.sw', [
            'version' => $version,
            'offline' => route('pwa.offline'),
        ])->render();

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function offline(): Response
    {
        return response()->view('pwa.offline', ['brand' => setting('brand_name'), 'phone' => setting('contact_phone')]);
    }
}
