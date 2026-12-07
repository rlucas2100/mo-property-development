<?php

return [

    // Keep search engines away until Mohit has approved the content (noindex on every page).
    'noindex' => (bool) env('SITE_NOINDEX', true),

    // The secret part of the cron address, /{prefix}/cron/{token}. Empty = the address is off.
    'cron_token' => env('CRON_TOKEN'),

    // Asked for on the first-run page (/{prefix}/setup) before the first account is made.
    // Empty on a laptop = not asked; on the live site the page stays shut until it is set.
    'setup_code' => env('SETUP_CODE'),

    // Where virtual tours and videos may be embedded from.
    'frame_sources' => [
        'https://my.matterport.com',
        'https://kuula.co',
        'https://momento360.com',
        'https://www.youtube-nocookie.com',
        'https://www.youtube.com',
        'https://player.vimeo.com',
    ],

    // Map tiles for the property maps (OpenStreetMap-based, no tracking cookies).
    'tile_sources' => [
        'https://tile.openstreetmap.org',
        'https://*.tile.openstreetmap.org',
    ],

];
