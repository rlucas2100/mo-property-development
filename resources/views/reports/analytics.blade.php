<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    @page { margin: 16mm 14mm 18mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; line-height: 1.55; color: #241530; letter-spacing: 0.01em; }
    h1, h2, h3 { font-family: 'DejaVu Serif', serif; color: #3b1550; font-weight: bold; margin: 0; }
    h1 { font-size: 19pt; color: #fff; }
    h2 { font-size: 13pt; margin: 20px 0 8px; padding-bottom: 4px; border-bottom: 1.5px solid #c9a96e; page-break-after: avoid; }
    h3 { font-size: 11pt; margin: 14px 0 6px; page-break-after: avoid; }
    p { margin: 0 0 6px; }
    .band { background: #3b1550; color: #fff; padding: 16px 18px 14px; border-bottom: 4px solid #c9a96e; }
    .band .brand { font-family: 'DejaVu Serif', serif; color: #e9d8b4; font-size: 10pt; letter-spacing: 0.12em; text-transform: uppercase; }
    .band .sub { color: #efe7f5; font-size: 10pt; margin-top: 4px; }
    .note { background: #fff6e0; border: 1px solid #c9a96e; padding: 8px 10px; margin: 12px 0; }
    .insights { width: 100%; border-collapse: collapse; margin-top: 4px; }
    .insights td { padding: 6px 8px; vertical-align: top; border-bottom: 1px solid #ece4f1; }
    .tag { display: inline-block; font-size: 8pt; font-weight: bold; padding: 2px 6px; border-radius: 3px; white-space: nowrap; }
    .tag-good { background: #e3f3e8; color: #1d5b33; }
    .tag-neutral { background: #efe9f5; color: #3b1550; }
    .tag-attention { background: #fdecd9; color: #7a3a00; }
    .cards { width: 100%; border-collapse: separate; border-spacing: 6px; margin: 0 -6px; }
    .card { background: #faf7f2; border: 1px solid #e6dcc9; border-top: 3px solid #4a1d6a; padding: 8px 10px; vertical-align: top; width: 33%; }
    .card .label { font-size: 8.5pt; color: #5b4a66; }
    .card .value { font-family: 'DejaVu Serif', serif; font-size: 15pt; color: #3b1550; font-weight: bold; }
    .card .change { font-size: 8.5pt; color: #5b4a66; }
    table.data { width: 100%; border-collapse: collapse; font-size: 8.8pt; margin-bottom: 4px; }
    table.data th { background: #efe9f5; color: #3b1550; text-align: left; padding: 5px 6px; border-bottom: 1.5px solid #c9a96e; }
    table.data td { padding: 4px 6px; border-bottom: 1px solid #ece4f1; vertical-align: top; }
    table.data tr:nth-child(even) td { background: #fcfaf7; }
    .num { text-align: right; white-space: nowrap; }
    .bars { width: 100%; border-collapse: collapse; font-size: 8.8pt; }
    .bars td { padding: 3px 6px; vertical-align: middle; }
    .bar { height: 10px; background: #4a1d6a; }
    .bar.gold { background: #c9a96e; }
    .strip { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .strip td { vertical-align: bottom; height: 90px; padding: 0 1px; }
    .strip .col { background: #4a1d6a; width: 100%; }
    .strip-labels td { font-size: 7pt; color: #5b4a66; text-align: center; padding-top: 2px; }
    .muted { color: #5b4a66; font-size: 8.5pt; }
    .avoid { page-break-inside: avoid; }
    footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 7.5pt; color: #7b6a86; text-align: center; }
</style>
</head>
<body>
<footer>{{ $brand }} · statistics report made {{ $made }} · visitor figures only count people who said yes to statistics</footer>

<div class="band">
    <div class="brand">{{ $brand }}</div>
    <h1>Statistics report</h1>
    <div class="sub">{{ $period['label'] }}: {{ $period['long'] }}. Compared with {{ $period['comparedWith'] }}.</div>
</div>

@if ($sample)
    <div class="note"><strong>Sample figures.</strong> This report includes the made-up sample data that comes with a new install. Remove it in Settings before relying on these numbers.</div>
@endif

<h2>In plain English</h2>
<table class="insights">
    @foreach ($data['insights'] as $insight)
        <tr>
            <td style="width: 92px;">
                <span class="tag tag-{{ $insight['tone'] }}">{{ ['good' => 'Good news', 'neutral' => 'Worth knowing', 'attention' => 'Needs attention'][$insight['tone']] ?? 'Note' }}</span>
            </td>
            <td>{{ $insight['text'] }}</td>
        </tr>
    @endforeach
</table>

@php
    $summary = collect($tables)->firstWhere('key', 'summary');
    $rows = $summary ? array_chunk($summary['rows'], 3) : [];
@endphp
<h2>The main figures</h2>
<table class="cards">
    @foreach ($rows as $chunk)
        <tr>
            @foreach ($chunk as $row)
                <td class="card avoid">
                    <div class="label">{{ $row[0] }}</div>
                    <div class="value">{{ $row[1] === '' ? 'None yet' : $row[1] }}</div>
                    <div class="change">{{ $row[3] !== '' ? $row[3].' on '.$period['comparedWith'] : ($row[2] !== '' ? 'Before: '.$row[2] : ' ') }}</div>
                </td>
            @endforeach
            @for ($i = count($chunk); $i < 3; $i++)
                <td></td>
            @endfor
        </tr>
    @endforeach
</table>

@if (! empty($data['visitors']['series']['visits']))
    @php
        $visits = $data['visitors']['series']['visits'];
        $labels = $data['visitors']['series']['labels'];
        $max = max(1, max($visits));
        $every = max(1, (int) ceil(count($visits) / 12));
    @endphp
    <div class="avoid">
        <h2>Visits over time</h2>
        <table class="strip">
            <tr>
                @foreach ($visits as $v)
                    <td><div class="col" style="height: {{ max(1, round($v / $max * 88)) }}px;"></div></td>
                @endforeach
            </tr>
        </table>
        <table class="strip strip-labels" style="table-layout: fixed; width: 100%;">
            <tr>
                @foreach ($labels as $i => $label)
                    <td>{{ $i % $every === 0 ? $label : '' }}</td>
                @endforeach
            </tr>
        </table>
        <p class="muted">Tallest bar: {{ number_format($max) }} visits.</p>
    </div>
@endif

@foreach (['channels' => 'Where visits came from', 'devices' => 'Devices'] as $key => $heading)
    @if (! empty($data['visitors'][$key]))
        <div class="avoid">
            <h3>{{ $heading }}</h3>
            <table class="bars">
                @foreach ($data['visitors'][$key] as $row)
                    <tr>
                        <td style="width: 34%;">{{ $row['label'] }}</td>
                        <td style="width: 50%;"><div class="bar" style="width: {{ max(1, $row['share']) }}%;"></div></td>
                        <td class="num" style="width: 16%;">{{ number_format($row['visits']) }} ({{ rtrim(rtrim(number_format($row['share'], 1), '0'), '.') }}%)</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
@endforeach

@if (! empty($data['finance']['months']))
    @php $maxMoney = max(1, max(array_map(fn ($m) => max($m['rent'] + $m['stays'], $m['costs']), $data['finance']['months']))); @endphp
    <div class="avoid">
        <h2>Money in and out, by month</h2>
        <table class="bars">
            @foreach ($data['finance']['months'] as $m)
                <tr>
                    <td style="width: 16%;">{{ $m['label'] }}</td>
                    <td style="width: 60%;">
                        <div class="bar" style="width: {{ max(0.5, round(($m['rent'] + $m['stays']) / $maxMoney * 100, 1)) }}%;"></div>
                        <div class="bar gold" style="width: {{ max(0.5, round($m['costs'] / $maxMoney * 100, 1)) }}%; margin-top: 2px;"></div>
                    </td>
                    <td class="num" style="width: 24%;">in {{ money($m['rent'] + $m['stays'], false) }} · out {{ money($m['costs'], false) }}</td>
                </tr>
            @endforeach
        </table>
        <p class="muted">Purple: money in (rent and short stays). Gold: costs.</p>
    </div>
@endif

@php
    $skip = ['summary', 'trend', 'channels', 'devices'];
    $titles = ['visitors' => 'Website visitors', 'marketing' => 'Homes and enquiries', 'finance' => 'Money', 'maintenance' => 'Repairs and complaints'];
    $shownSection = null;
@endphp
@foreach ($tables as $table)
    @continue(in_array($table['key'], $skip, true))
    @if ($shownSection !== $table['section'])
        @php $shownSection = $table['section']; @endphp
        <h2>{{ $titles[$table['section']] ?? '' }}</h2>
    @endif
    <h3>{{ $table['title'] }}</h3>
    <table class="data">
        <thead>
            <tr>
                @foreach ($table['headers'] as $i => $header)
                    <th @class(['num' => $i > 0 && is_numeric($table['rows'][0][$i] ?? null)])>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach (array_slice($table['rows'], 0, 25) as $row)
                <tr>
                    @foreach ($row as $i => $cell)
                        <td @class(['num' => $i > 0 && (is_numeric($cell) || preg_match('/^[£+\-]?[\d,.]+(%| sec| min.*| hours| days)?$/u', (string) $cell))])>{{ is_float($cell) ? rtrim(rtrim(number_format($cell, 1), '0'), '.') : (is_int($cell) ? number_format($cell) : $cell) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    @if (count($table['rows']) > 25)
        <p class="muted">Showing the first 25 of {{ count($table['rows']) }}. The spreadsheet download has them all.</p>
    @endif
@endforeach

<p class="muted" style="margin-top: 18px;">Visitor numbers only include people who said yes to statistics in the cookie banner, so the real numbers are higher. Towns are approximate. IP geolocation by DB-IP (db-ip.com).</p>
</body>
</html>
