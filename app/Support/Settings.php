<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Texts and switches edited in Admin > Settings. Read through setting('key').
 */
final class Settings
{
    /** Defaults for every key; the admin form edits exactly these. */
    public const DEFAULTS = [
        'brand_name' => 'MoLiving',
        'brand_tagline' => 'Rooms and homes in London and Surrey, privately owned and managed.',
        'contact_name' => 'Mohit',
        'contact_phone' => '',
        'contact_whatsapp' => '',
        'contact_email' => '',
        'office_hours' => 'Monday to Saturday, 9am to 7pm',
        'emergency_note' => 'For a gas leak call the National Gas Emergency line on 0800 111 999 straight away. For a power cut call 105. For fire or danger to life call 999.',
        'notify_email' => '',
        'bank_details_note' => 'Please pay rent by standing order to the account in your tenancy agreement, using your room name as the reference.',
        'response_targets' => ['emergency' => 24, 'urgent' => 72, 'routine' => 336, 'low' => 672], // hours
        'digest_enabled' => true,
        // Send long messages to Claude for a better short version (needs ANTHROPIC_API_KEY).
        'ai_summaries' => false,
        // Making Tax Digital quarterly reminders (rental income over £50,000 from April 2026).
        'mtd_enabled' => true,
        // Visitor statistics (only for visitors who say yes in the cookie banner).
        'analytics_enabled' => true,
        'analytics_raw_days' => 180,        // each visit's details, then deleted
        'analytics_summary_months' => 36,   // daily totals and lettings steps, then deleted
        // Text message alerts (each person chooses theirs under Account > Alerts).
        'sms_enabled' => true,
        'sms_monthly_cap' => 150,           // texts a month for everyone together; 0 = no limit
        // Letting and managing homes for other landlords: the Landlords page. Until the
        // fees and the redress scheme are filled in, it asks landlords to register interest.
        'agency_enabled' => true,
        'agency_fees' => '',                // one per line, "What it's for: the fee, including VAT"
        'agency_redress' => '',             // e.g. The Property Ombudsman, membership number
        'agency_cmp' => '',                 // client money protection scheme, membership number
        'agency_cmp_url' => '',             // a link to the scheme's certificate
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : ($default ?? (self::DEFAULTS[$key] ?? null));
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return Cache::rememberForever('site-settings', function () {
            $stored = [];
            try {
                if (Schema::hasTable('settings')) {
                    $stored = Setting::query()->pluck('value', 'key')->all();
                }
            } catch (Throwable) {
                // Database not ready yet (first visit before install): fall back to defaults.
            }

            return array_merge(self::DEFAULTS, $stored);
        });
    }

    /** @param array<string, mixed> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('site-settings');
    }
}
