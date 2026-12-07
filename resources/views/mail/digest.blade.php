@php
    $titles = ['needs_you' => 'Needs you today', 'today' => 'Happening today', 'coming_up' => 'Coming up this week'];
    $accents = ['needs_you' => '#9b2c4f', 'today' => '#4b2a7b', 'coming_up' => '#8a6d1f'];
@endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $brand }}: {{ $date }}</title>
</head>
<body style="margin:0;padding:0;background:#f6f1e7;color:#1f1530;font-family:Lexend,'Atkinson Hyperlegible',Verdana,Arial,sans-serif;font-size:18px;line-height:1.6;">
    <div style="max-width:600px;margin:0 auto;padding:24px 20px;">
        <p style="margin:0 0 4px;font-size:14px;letter-spacing:.08em;text-transform:uppercase;color:#6b5a85;">{{ $brand }}</p>
        <h1 style="margin:0 0 20px;font-size:26px;line-height:1.3;color:#2a1546;font-weight:600;">{{ $date }}</h1>

        @foreach ($sections as $key => $items)
            <div style="background:#ffffff;border-radius:14px;border-left:6px solid {{ $accents[$key] ?? '#4b2a7b' }};padding:16px 20px;margin:0 0 18px;">
                <h2 style="margin:0 0 10px;font-size:20px;color:#2a1546;">{{ $titles[$key] ?? $key }}</h2>
                <ul style="margin:0;padding:0 0 0 20px;">
                    @foreach ($items as $item)
                        <li style="margin:0 0 10px;">
                            <a href="{{ $item['url'] }}" style="color:#1f1530;text-decoration:underline;text-decoration-color:#b9a6d6;">{{ $item['text'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <p style="margin:24px 0;">
            <a href="{{ $dashboard }}" style="display:inline-block;background:#3b1f63;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:600;">Open the dashboard</a>
        </p>
        <p style="margin:0;font-size:14px;color:#6b5a85;">You get this email each morning when something needs attention. Turn it off in Settings.</p>
    </div>
</body>
</html>
