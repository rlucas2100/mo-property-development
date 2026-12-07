<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background:#f6f1e7;color:#1f1530;font-family:Lexend,'Atkinson Hyperlegible',Verdana,Arial,sans-serif;font-size:18px;line-height:1.6;">
    <div style="max-width:600px;margin:0 auto;padding:24px 20px;">
        <p style="margin:0 0 4px;font-size:14px;letter-spacing:.08em;text-transform:uppercase;color:#6b5a85;">{{ $brand }}</p>
        <div style="background:#ffffff;border-radius:14px;border-left:6px solid {{ $urgent ? '#9b2c4f' : '#4b2a7b' }};padding:18px 22px;margin:12px 0 18px;">
            <h1 style="margin:0 0 12px;font-size:22px;line-height:1.3;color:#2a1546;font-weight:600;">{{ $heading }}</h1>
            @foreach ($lines as $line)
                <p style="margin:0 0 10px;">{{ $line }}</p>
            @endforeach
        </div>
        <p style="margin:0 0 24px;">
            <a href="{{ $url }}" style="display:inline-block;background:#3b1f63;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:600;">{{ $button }}</a>
        </p>
        <p style="margin:0;font-size:14px;color:#6b5a85;">Sent by the {{ $brand }} website. Change who gets these emails in Admin, Settings.</p>
    </div>
</body>
</html>
