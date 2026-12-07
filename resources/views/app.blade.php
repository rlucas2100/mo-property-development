<!DOCTYPE html>
<html lang="en-GB" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#3b1550">

        @if (! empty($noindex) || config('site.noindex'))
            <meta name="robots" content="noindex, nofollow">
        @endif

        {{-- Search engines and link previews read these from the first page load. --}}
        @isset($seo)
            <meta name="description" content="{{ $seo['description'] }}">
            <link rel="canonical" href="{{ $seo['canonical'] }}">
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="{{ setting('brand_name') }}">
            <meta property="og:title" content="{{ $seo['title'] }}">
            <meta property="og:description" content="{{ $seo['description'] }}">
            <meta property="og:url" content="{{ $seo['canonical'] }}">
            <meta property="og:locale" content="en_GB">
            @if (! empty($seo['image']))
                <meta property="og:image" content="{{ $seo['image'] }}">
                <meta name="twitter:card" content="summary_large_image">
            @endif
            @foreach ($seo['jsonLd'] ?? [] as $ld)
                <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
            @endforeach
        @endisset

        {{-- Apply dark mode before the page paints. The nonce lets it past the content security policy. --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function () {
                var appearance = @json($appearance ?? 'system');
                if (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <style>
            html { background-color: #f7f5fa; }
            html.dark { background-color: #160b1e; }
        </style>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        @if (! empty($page['props']['manifest']))
            <link rel="manifest" href="{{ $page['props']['manifest'] }}">
        @endif


        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ $seo['title'] ?? setting('brand_name') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
