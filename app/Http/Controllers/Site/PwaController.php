<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * The installable app: "Add to Home Screen" on a phone opens the admin like an
 * app for the team, and a tenant's own page for them. The service worker below
 * would keep the app's own files for speed and show a friendly page when there
 * is no signal, never tenants' details. It isn't switched on yet: no page
 * registers it.
 */
class PwaController extends Controller
{
    /** The team's app: it opens the admin. */
    public function manifest(): JsonResponse
    {
        $brand = (string) setting('brand_name');
        $scope = rtrim(route('home'), '/').'/';

        return $this->app([
            'id' => $scope,
            'name' => $brand,
            'short_name' => strtok($brand, ' ') ?: $brand,
            'description' => setting('brand_tagline'),
            'start_url' => route('admin.dashboard').'?app=1',
            'scope' => $scope,
            'shortcuts' => [
                ['name' => 'Add a message', 'short_name' => 'New message', 'url' => route('admin.messages.create')],
                ['name' => 'Messages', 'url' => route('admin.messages.index')],
                ['name' => 'Repairs', 'url' => route('admin.issues.index')],
                ['name' => 'Calendar', 'url' => route('admin.calendar')],
            ],
        ], 'public, max-age=3600');
    }

    /**
     * A tenant's app: saved to the home screen from their private page, it opens
     * that page rather than the team's sign-in. Only someone with the link can
     * get it, and it stops working when a new link replaces the old one.
     */
    public function tenant(string $token): JsonResponse
    {
        abort_unless(Tenancy::findByPortalToken($token), 404);

        $brand = (string) setting('brand_name');
        $page = route('tenant.portal', ['token' => $token]);

        return $this->app([
            'id' => $page,
            'name' => 'Your home at '.$brand,
            'short_name' => strtok($brand, ' ') ?: $brand,
            'description' => 'Report a repair, send a message and see your rent.',
            'start_url' => $page,
            'scope' => $page,
        ], 'private, no-store');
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

    /**
     * What every version of the app shares: the look, and the icons.
     *
     * @param  array<string, mixed>  $app
     */
    private function app(array $app, string $cache): JsonResponse
    {
        return response()->json($app + [
            'lang' => 'en-GB',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#2a0e3a',
            'theme_color' => '#3b1550',
            'icons' => [
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('icons/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => $cache]);
    }
}
