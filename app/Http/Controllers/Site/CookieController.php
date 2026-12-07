<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEvent;
use App\Models\CookiePreference;
use App\Services\Analytics\Collector;
use App\Services\Analytics\Consent;
use App\Services\Analytics\SitePages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Saves a visitor's cookie choice from the banner or the Cookies page. Saying
 * no (or changing your mind later) removes the statistics cookies and deletes
 * the visits already recorded under them.
 */
class CookieController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'analytics' => ['required', 'boolean'],
            'action' => ['required', 'in:accept_all,reject_optional,custom,withdraw'],
            'page' => ['nullable', 'string', 'max:2000'],
        ]);

        $previous = Consent::fromRequest($request);
        $consent = new Consent($previous?->id ?? (string) Str::uuid(), (bool) $data['analytics'], (string) config('analytics.policy_version'));
        $action = $data['action'] === 'custom' && $previous?->analytics && ! $consent->analytics ? 'withdraw' : $data['action'];

        try {
            CookiePreference::query()->create([
                'consent_id' => $consent->id,
                'analytics' => $consent->analytics,
                'action' => $action,
                'policy_version' => $consent->version,
                'page' => isset($data['page']) ? mb_substr(SitePages::path($data['page']), 0, 160) : null,
            ]);
        } catch (Throwable $e) {
            report($e);   // the choice still counts, even if the record can't be saved
        }

        $response = response()->json(['consent' => ['analytics' => $consent->analytics, 'version' => $consent->version]]);
        $response->headers->setCookie($consent->cookie($request));

        if (! $consent->analytics) {
            try {
                if ($code = Collector::visitorCode($request)) {
                    AnalyticsEvent::query()->where('visitor', $code)->where('is_sample', false)->delete();
                }
            } catch (Throwable $e) {
                report($e);
            }
            foreach (['visitor', 'session'] as $name) {
                $response->headers->setCookie(Consent::forget($request, (string) config("analytics.cookies.{$name}")));
            }
        }

        return $response;
    }
}
