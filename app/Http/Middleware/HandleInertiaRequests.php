<?php

namespace App\Http\Middleware;

use App\Models\Enquiry;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Task;
use App\Services\Analytics\Collector;
use App\Services\Analytics\Consent;
use App\Services\ClaudeSummaries;
use App\Support\Reading;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Throwable;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();
        $inAdmin = $user && $request->routeIs('admin.*', 'profile.*', 'security.*', 'appearance.*', 'account');

        return [
            ...parent::share($request),
            'name' => setting('brand_name'),
            // The app a phone can install from this page: a tenant's own page for
            // them, the admin for the team, and none for visitors to the public
            // pages, who would only find a sign-in page in it.
            'manifest' => match (true) {
                $request->routeIs('tenant.portal') => route('tenant.portal.manifest', ['token' => (string) $request->route('token')]),
                $user !== null => route('pwa.manifest'),
                default => null,
            },
            'site' => fn () => [
                'brand' => setting('brand_name'),
                'tagline' => setting('brand_tagline'),
                'contactName' => setting('contact_name'),
                'phone' => setting('contact_phone'),
                'whatsapp' => setting('contact_whatsapp'),
                'email' => setting('contact_email'),
                'hours' => setting('office_hours'),
                'emergency' => setting('emergency_note'),
                'home' => route('home'),
                'noindex' => (bool) config('site.noindex'),
                'agency' => (bool) setting('agency_enabled'),   // the Landlords page is on
                'year' => now()->year,
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'firstName' => $user->firstName(),
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'roles' => $user->getRoleNames()->all(),
                    'can' => $user->hasRole('owner')
                        ? array_keys(RolesSeeder::PERMISSIONS)
                        : $user->getAllPermissions()->pluck('name')->all(),
                    'two_factor_enabled' => ! is_null($user->two_factor_confirmed_at),
                    'email_verified_at' => $user->email_verified_at,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ] : null,
            ],
            // Reading settings: saved per person once signed in; visitors keep theirs in the browser.
            'reading' => $user ? $user->reading() : null,
            'readingDefaults' => Reading::DEFAULTS,
            'badges' => $inAdmin ? fn () => [
                'messages' => Message::query()->where('status', 'new')->count(),
                'issues' => Issue::query()->where('status', 'new')->count(),
                'enquiries' => Enquiry::query()->where('status', 'new')->count(),
                'tasks' => Task::query()->open()->whereNotNull('due_on')->whereDate('due_on', '<=', today())->count(),
            ] : null,
            'features' => $inAdmin ? fn () => [
                'claude' => ClaudeSummaries::enabled(),
                'stripe' => filled(config('services.stripe.secret')),
            ] : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'analytics' => fn () => $this->analytics($request),
        ];
    }

    /**
     * The cookie banner and visitor statistics: shown and sent only on public
     * pages, never for staff, and statistics only after a yes.
     *
     * @return array<string, mixed>
     */
    private function analytics(Request $request): array
    {
        try {
            $public = in_array($request->route()?->getName(), config('analytics.public_routes', []), true);
            $enabled = Collector::enabled();
            $consent = Consent::fromRequest($request);
            $staff = $request->user() !== null;

            return [
                'enabled' => $enabled,
                'banner' => $enabled && $public && ! $staff && $consent === null,
                'consent' => $consent ? ['analytics' => $consent->analytics] : null,
                'track' => $public && ! $staff && Collector::allowed($request),
                'collectUrl' => route('analytics.collect'),
                'consentUrl' => route('cookies.store'),
                'cookiesUrl' => route('cookies'),
            ];
        } catch (Throwable) {
            return ['enabled' => false, 'banner' => false, 'consent' => null, 'track' => false, 'collectUrl' => null, 'consentUrl' => null, 'cookiesUrl' => null];
        }
    }
}
