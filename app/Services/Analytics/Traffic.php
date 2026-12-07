<?php

namespace App\Services\Analytics;

/** Where a visit came from, sorted into a few plain groups. */
final class Traffic
{
    public const CHANNELS = [
        'search' => 'Search engines',
        'listing' => 'Property websites',
        'social' => 'Social media and WhatsApp',
        'direct' => 'Typed in or bookmarked',
        'referral' => 'Other websites',
        'email' => 'Email',
        'campaign' => 'Campaign links',
    ];

    private const SEARCH = ['google.', 'bing.com', 'duckduckgo.com', 'yahoo.', 'ecosia.org', 'baidu.com', 'yandex.', 'startpage.com', 'qwant.com', 'search.brave.com', 'perplexity.ai', 'chatgpt.com', 'copilot.microsoft.com'];

    private const LISTING = ['spareroom.', 'rightmove.', 'zoopla.', 'openrent.', 'airbnb.', 'booking.com', 'gumtree.', 'onthemarket.', 'idealflatmate.', 'roomgo.', 'vrbo.', 'flatmatch.', 'badi.'];

    private const SOCIAL = ['facebook.', 'fb.me', 'instagram.', 't.co', 'twitter.', 'x.com', 'linkedin.', 'lnkd.in', 'pinterest.', 'reddit.', 'tiktok.', 'youtube.', 'whatsapp.', 'wa.me', 'snapchat.', 'threads.net', 'nextdoor.', 'telegram.'];

    private const EMAIL = ['mail.google.', 'outlook.live.', 'outlook.office', 'mail.yahoo.', 'webmail.', 'mail.proton', 'mail.aol.'];

    /**
     * @param  array{utm_source?: ?string, utm_medium?: ?string}  $utm
     * @return array{channel: string, referrer: ?string}
     */
    public static function classify(?string $referrerUrl, string $ownHost, array $utm = []): array
    {
        $host = self::host($referrerUrl);
        $own = self::host('https://'.$ownHost);
        if ($host === $own) {
            $host = null;      // a new visit that started on one of our own pages
        }

        $medium = strtolower((string) ($utm['utm_medium'] ?? ''));
        $source = strtolower((string) ($utm['utm_source'] ?? ''));

        if ($medium !== '' || $source !== '') {
            $channel = match (true) {
                $medium === 'email' || $source === 'newsletter' => 'email',
                in_array($medium, ['social', 'social-media', 'sm'], true) || self::matches($source, self::SOCIAL) => 'social',
                self::matches($source, self::LISTING) => 'listing',
                default => 'campaign',
            };

            return ['channel' => $channel, 'referrer' => $host ?? (($source !== '' ? mb_substr($source, 0, 120) : null))];
        }

        if ($host === null) {
            return ['channel' => 'direct', 'referrer' => null];
        }

        $channel = match (true) {
            self::matches($host, self::EMAIL) => 'email',
            self::matches($host, self::SEARCH) => 'search',
            self::matches($host, self::LISTING) => 'listing',
            self::matches($host, self::SOCIAL) => 'social',
            default => 'referral',
        };

        return ['channel' => $channel, 'referrer' => $host];
    }

    /** "https://www.google.co.uk/search?q=..." -> "google.co.uk" (the rest of the address is never kept). */
    public static function host(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^(www\d?|m|l|lm)\./', '', $host);

        return $host !== '' ? mb_substr($host, 0, 120) : null;
    }

    public static function label(?string $channel): string
    {
        return self::CHANNELS[$channel] ?? 'Unknown';
    }

    /** @param list<string> $needles */
    private static function matches(string $host, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_starts_with($host, $needle) || str_contains($host, '.'.$needle) || $host === rtrim($needle, '.')) {
                return true;
            }
        }

        return false;
    }
}
