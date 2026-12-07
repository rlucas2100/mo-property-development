<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\Analytics\Aggregator;
use App\Services\Analytics\Collector;
use App\Services\Analytics\Dashboard;
use App\Services\Analytics\GeoLocator;
use App\Services\Analytics\Period;
use App\Services\Analytics\ReportTables;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Admin > Statistics: website visitors, listings, money and repairs in one place, with downloads. */
class AnalyticsController extends Controller
{
    public function index(Request $request, Dashboard $dashboard, Aggregator $aggregator): Response
    {
        [$period, $propertyId, $withSample, $can] = $this->filters($request);

        try {
            $aggregator->refreshToday();
        } catch (Throwable $e) {
            report($e);
        }

        $query = array_filter([
            'range' => $period->preset,
            'from' => $period->preset === 'custom' ? $period->from->toDateString() : null,
            'to' => $period->preset === 'custom' ? $period->to->toDateString() : null,
            'property' => $propertyId,
            'sample' => $withSample ? null : 0,
        ], fn ($v) => $v !== null);

        return Inertia::render('admin/Analytics/Index', [
            'filters' => $period->toArray() + ['property' => $propertyId, 'sample' => $withSample],
            'presets' => collect(Period::PRESETS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'homes' => Property::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->map(fn ($p) => ['id' => $p->id, 'name' => $p->name]),
            'data' => Inertia::defer(fn () => $dashboard->build($period, $propertyId, $withSample, $can)),
            'can' => $can,
            'hasSample' => Dashboard::hasSample(),
            'exports' => [
                'csv' => route('admin.analytics.csv', $query),
                'pdf' => route('admin.analytics.pdf', $query),
                'sections' => collect(ReportTables::SECTIONS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            ],
            'tracking' => [
                'enabled' => Collector::enabled(),
                'geoip' => GeoLocator::available(),
                'rawDays' => Aggregator::rawDays(),
                'summaryMonths' => Aggregator::summaryMonths(),
                'settingsUrl' => $request->user()->can('manage settings') ? route('admin.settings.edit') : null,
            ],
        ]);
    }

    /** The figures as a spreadsheet: every table, or one section. */
    public function csv(Request $request, Dashboard $dashboard): StreamedResponse
    {
        [$period, $propertyId, $withSample, $can] = $this->filters($request);
        $section = array_key_exists((string) $request->query('section'), ReportTables::SECTIONS) ? (string) $request->query('section') : 'all';
        $data = $dashboard->build($period, $propertyId, $withSample, $can);
        $tables = array_values(array_filter(ReportTables::from($data, true), fn ($t) => $section === 'all' || $t['section'] === $section || $t['section'] === 'summary'));
        $title = $this->title($period, $propertyId);

        $name = 'statistics-'.$period->from->toDateString().'-to-'.$period->to->toDateString().($section !== 'all' ? '-'.$section : '').'.csv';

        return response()->streamDownload(function () use ($tables, $data, $title, $withSample) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel shows the £ sign correctly
            self::row($out, [$title]);
            if ($withSample && Dashboard::hasSample()) {
                self::row($out, ['Includes made-up sample figures. Remove them in Settings before relying on these numbers.']);
            }
            self::row($out, []);
            self::row($out, ['In plain English']);
            foreach ($data['insights'] as $insight) {
                self::row($out, [$insight['text']]);
            }
            foreach ($tables as $table) {
                self::row($out, []);
                self::row($out, [$table['title']]);
                self::row($out, $table['headers']);
                foreach ($table['rows'] as $row) {
                    self::row($out, $row);
                }
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** A printable report with the summary, the plain-English points and the main tables. */
    public function pdf(Request $request, Dashboard $dashboard): HttpResponse
    {
        [$period, $propertyId, $withSample, $can] = $this->filters($request);
        $data = $dashboard->build($period, $propertyId, $withSample, $can);

        $html = view('reports.analytics', [
            'title' => $this->title($period, $propertyId),
            'brand' => setting('brand_name'),
            'period' => $period->toArray(),
            'data' => $data,
            'tables' => ReportTables::from($data, false),
            'sample' => $withSample && Dashboard::hasSample(),
            'made' => now()->format('j F Y \a\t g:ia'),
        ])->render();

        @set_time_limit(120);
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'defaultPaperSize' => 'a4']);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        $name = 'statistics-'.$period->from->toDateString().'-to-'.$period->to->toDateString().'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return array{0: Period, 1: ?int, 2: bool, 3: array{money: bool}} */
    private function filters(Request $request): array
    {
        $propertyId = $request->integer('property') ?: null;
        if ($propertyId && ! Property::query()->whereKey($propertyId)->exists()) {
            $propertyId = null;
        }

        return [
            Period::fromRequest($request),
            $propertyId,
            $request->query('sample') !== '0',
            ['money' => $request->user()->can('view money')],
        ];
    }

    private function title(Period $period, ?int $propertyId): string
    {
        $home = $propertyId ? Property::query()->whereKey($propertyId)->value('name') : null;

        return setting('brand_name').' statistics: '.($home ? $home.', ' : '').Str::lcfirst($period->label()).' ('.$period->toArray()['long'].')';
    }

    /** One spreadsheet row. Text that starts like a formula is made safe so Excel shows it as text. */
    private static function row($out, array $cells): void
    {
        fputcsv($out, array_map(fn ($c) => is_string($c) && $c !== '' && in_array($c[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($c) ? "'".$c : $c, $cells));
    }
}
