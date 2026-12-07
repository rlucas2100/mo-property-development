<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#2a1546">
    <title>No signal · {{ $brand }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #1b1029; color: #f6f1e7; font: 19px/1.6 Lexend, Verdana, sans-serif; }
        main { max-width: 32rem; padding: 2rem 1.5rem; text-align: center; }
        h1 { font: 600 2rem/1.2 'Cormorant Garamond', Georgia, serif; color: #e7c97a; margin: 0 0 1rem; }
        p { margin: 0 0 1rem; }
        .button { display: inline-block; margin-top: 1rem; font-weight: 600; color: #1b1029; background: #e7c97a; border-radius: 999px; padding: .75rem 1.5rem; text-decoration: none; }
        .button:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
        a { color: #e7c97a; }
    </style>
</head>
<body>
    <main>
        <h1>No signal just now</h1>
        <p>Your phone isn't connected to the internet, so this page can't load.</p>
        <p>Nothing you saved has been lost. Try again when you have signal or Wi-Fi.</p>
        @if ($phone)
            <p>In an emergency, call <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>. For a gas leak call 0800 111 999.</p>
        @else
            <p>For a gas leak call 0800 111 999. For fire or danger to life call 999.</p>
        @endif
        {{-- An empty link reloads the page that was asked for (inline scripts are blocked by the security rules). --}}
        <a class="button" href="">Try again</a>
    </main>
</body>
</html>
