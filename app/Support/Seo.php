<?php

namespace App\Support;

/**
 * Title, description and structured data for a public page. Rendered into the
 * first HTML response (app.blade.php) so search engines and link previews see
 * it without running any JavaScript.
 */
final class Seo
{
    /** @param list<array<string, mixed>> $jsonLd */
    public static function make(string $title, string $description, array $jsonLd = [], ?string $image = null): array
    {
        $brand = (string) setting('brand_name');

        return [
            'title' => $title === $brand ? $brand : $title.' | '.$brand,
            'description' => mb_strimwidth(trim(preg_replace('/\s+/', ' ', $description)), 0, 160, '…'),
            'canonical' => url()->current(),
            'image' => $image,
            'jsonLd' => [self::organisation(), ...$jsonLd],
        ];
    }

    /** The business itself, on every page. */
    public static function organisation(): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateAgent',
            '@id' => route('home').'#business',
            'name' => setting('brand_name'),
            'description' => setting('brand_tagline'),
            'url' => route('home'),
            'telephone' => setting('contact_phone') ?: null,
            'email' => setting('contact_email') ?: null,
            'areaServed' => ['Clapham Junction', 'Battersea', 'Wandsworth', 'Hammersmith', 'London Bridge', 'Southwark', 'London', 'Surrey'],
        ]);
    }

    /** @param list<array{name: string, url: string}> $items */
    public static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($item, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ])->all(),
        ];
    }
}
