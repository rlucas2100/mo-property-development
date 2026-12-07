<?php

/*
| Visitor statistics. Nothing is recorded unless the visitor chooses "Accept
| all" (or turns statistics on) in the cookie banner. The owner can also turn
| statistics off, and set how long they are kept, in Admin > Settings.
*/

return [
    // Turn off completely (for example on a test copy of the site).
    'enabled' => (bool) env('ANALYTICS_ENABLED', true),

    // Visits from your own computer while building the site are left out unless this is on.
    'track_local' => (bool) env('ANALYTICS_TRACK_LOCAL', false),

    // Addresses to leave out, comma separated (checked in memory, never stored).
    'exclude_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ANALYTICS_EXCLUDE_IPS', ''))))),

    // DB-IP's free "IP to City Lite" database (MMDB format), for town-level locations.
    // Download it with: php artisan analytics:geoip   (or see the README).
    'geoip_path' => env('ANALYTICS_GEOIP_PATH', storage_path('app/geoip/dbip-city-lite.mmdb')),

    // Queue connection for recording visits; null uses the app's default.
    'queue' => env('ANALYTICS_QUEUE_CONNECTION'),

    'cookies' => [
        'consent' => 'tyr_consent',   // remembers the visitor's choice (essential)
        'visitor' => 'tyr_vid',       // a random code, so repeat visits count once (statistics)
        'session' => 'tyr_sid',       // groups the pages of one visit (statistics)
        'staff' => 'tyr_staff',       // set when someone signs in, so their own visits are left out
    ],

    'consent_days' => 182,            // ask again after about six months
    'visitor_days' => 182,
    'session_minutes' => 30,

    // How many days of made-up history the sample data adds (13 months).
    'demo_days' => (int) env('ANALYTICS_DEMO_DAYS', 395),

    // Change this when the cookie policy changes, so everyone is asked again.
    'policy_version' => '2026-12',

    // Only these pages are counted. Admin, tenant links, payments and sign-in never are.
    'public_routes' => [
        'home', 'properties.index', 'properties.show', 'rooms.show', 'short-stays',
        'london', 'surrey', 'areas.show', 'enquiries.create', 'enquiries.thanks',
        'tenants.help', 'about', 'privacy', 'cookies', 'accessibility', 'credits',
    ],
];
