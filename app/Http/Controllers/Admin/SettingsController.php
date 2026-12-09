<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AnalyticsEvent;
use App\Models\Booking;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\Analytics\GeoIpDownloader;
use App\Services\Analytics\GeoLocator;
use App\Services\Automation;
use App\Services\ClaudeSummaries;
use App\Services\Sms\Texts;
use App\Services\StripePayments;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** The owner's settings: contact details shown on the site, alerts, and the extras. */
class SettingsController extends Controller
{
    public function edit(Automation $automation): Response
    {
        $token = config('site.cron_token');

        return Inertia::render('admin/Settings/Edit', [
            'settings' => Settings::all(),
            'automation' => $automation->lastRuns(),
            'claude' => [
                'configured' => ClaudeSummaries::configured(),
                'model' => config('services.anthropic.model'),
            ],
            'stripe' => [
                'enabled' => StripePayments::enabled(),
                'keySet' => (bool) config('services.stripe.secret'),
                'webhookSet' => (bool) config('services.stripe.webhook_secret'),
                'webhookUrl' => route('stripe.webhook'),
            ],
            'cronUrl' => $token ? route('cron', ['token' => $token]) : null,
            'mail' => [
                'sends' => ! in_array(config('mail.default'), ['log', 'array'], true),
                'from' => config('mail.from.address'),
            ],
            'analytics' => [
                'geoip' => GeoLocator::available(),
                'geoipPath' => str_replace(base_path().DIRECTORY_SEPARATOR, '', GeoLocator::path()),
                'events' => AnalyticsEvent::query()->where('is_sample', false)->count(),
                'url' => route('admin.analytics.index'),
                'downloadUrl' => route('admin.settings.geoip'),
            ],
            'sms' => Texts::status() + ['alertsUrl' => route('alerts.edit')],
            'sample' => [
                'tenants' => Tenant::query()->where('is_sample', true)->count(),
                'tenancies' => Tenancy::query()->where('is_sample', true)->count(),
                'issues' => Issue::query()->where('is_sample', true)->count(),
                'messages' => Message::query()->where('is_sample', true)->count(),
                'bookings' => Booking::query()->where('is_sample', true)->count(),
                'visits' => AnalyticsEvent::query()->where('is_sample', true)->where('type', 'page_view')->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['sometimes', 'required', 'string', 'max:60'],
            'brand_tagline' => ['sometimes', 'nullable', 'string', 'max:200'],
            'contact_name' => ['sometimes', 'required', 'string', 'max:60'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'contact_whatsapp' => ['sometimes', 'nullable', 'string', 'max:40'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'office_hours' => ['sometimes', 'nullable', 'string', 'max:120'],
            'emergency_note' => ['sometimes', 'nullable', 'string', 'max:600'],
            'notify_email' => ['sometimes', 'nullable', 'string', 'max:500'],
            'bank_details_note' => ['sometimes', 'nullable', 'string', 'max:600'],
            'response_targets' => ['sometimes', 'array'],
            'response_targets.emergency' => ['required_with:response_targets', 'integer', 'min:1', 'max:72'],
            'response_targets.urgent' => ['required_with:response_targets', 'integer', 'min:1', 'max:336'],
            'response_targets.routine' => ['required_with:response_targets', 'integer', 'min:1', 'max:1344'],
            'response_targets.low' => ['required_with:response_targets', 'integer', 'min:1', 'max:2688'],
            'digest_enabled' => ['sometimes', 'boolean'],
            'ai_summaries' => ['sometimes', 'boolean'],
            'mtd_enabled' => ['sometimes', 'boolean'],
            'analytics_enabled' => ['sometimes', 'boolean'],
            'analytics_raw_days' => ['sometimes', 'integer', 'min:30', 'max:730'],
            'analytics_summary_months' => ['sometimes', 'integer', 'min:12', 'max:120'],
            'sms_enabled' => ['sometimes', 'boolean'],
            'sms_monthly_cap' => ['sometimes', 'integer', 'min:0', 'max:5000'],
            'agency_enabled' => ['sometimes', 'boolean'],
            'agency_fees' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'agency_redress' => ['sometimes', 'nullable', 'string', 'max:200'],
            'agency_cmp' => ['sometimes', 'nullable', 'string', 'max:200'],
            'agency_cmp_url' => ['sometimes', 'nullable', 'url:https', 'max:500'],
        ], [
            'agency_cmp_url.url' => 'Paste the full link to the certificate, starting with https://',
        ]);

        if (! empty($data['notify_email'])) {
            $emails = collect(explode(',', $data['notify_email']))->map(fn ($e) => trim($e))->filter();
            $bad = $emails->reject(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
            if ($bad->isNotEmpty()) {
                throw ValidationException::withMessages(['notify_email' => 'Please check this email address: '.$bad->first()]);
            }
            $data['notify_email'] = $emails->implode(', ');
        }
        if (($data['ai_summaries'] ?? false) && ! ClaudeSummaries::configured()) {
            throw ValidationException::withMessages(['ai_summaries' => 'Add the Claude API key to the server settings first.']);
        }

        Settings::put($data);
        Activity::log('settings_updated', 'Settings changed');
        $this->toast('Settings saved.');

        return back();
    }

    /**
     * Fetch the free DB-IP town database for the visitor statistics (the live
     * server has no command line). If the server can't, the page explains how
     * to upload the file instead.
     */
    public function geoip(): RedirectResponse
    {
        @set_time_limit(300);

        try {
            $result = GeoIpDownloader::download();
            Activity::log('settings_updated', 'Visitor location database updated ('.$result['month'].')');
            $this->toast('Location database added ('.$result['month'].'). New visits will show towns.');
        } catch (Throwable $e) {
            report($e);
            $this->toast('The server could not download it. The steps on this page show how to upload it instead.', 'error');
        }

        return back();
    }

    /** Run the automatic jobs now: rent charges, reminders and calendar checks. */
    public function runNow(Automation $automation): RedirectResponse
    {
        $ran = $automation->runDue(force: true);

        if (isset($ran['skipped'])) {
            $this->toast('The automatic jobs are already running. Try again in a minute.', 'error');
        } else {
            $this->toast('Done. Rent charges, reminders and calendars are up to date.');
        }

        return back();
    }
}
