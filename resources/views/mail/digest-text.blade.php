@php($titles = ['needs_you' => 'NEEDS YOU TODAY', 'today' => 'HAPPENING TODAY', 'coming_up' => 'COMING UP THIS WEEK'])
{{ $brand }}: {{ $date }}

@foreach ($sections as $key => $items)
{{ $titles[$key] ?? $key }}
@foreach ($items as $item)
- {{ $item['text'] }}
  {{ $item['url'] }}
@endforeach

@endforeach
Open the dashboard: {{ $dashboard }}

You get this email each morning when something needs attention. Turn it off in Settings.
