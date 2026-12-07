<?php

namespace App\Services\Analytics;

use App\Support\Money;

/**
 * The dashboard's figures as plain tables, for the spreadsheet (CSV) and the
 * printable report (PDF). The spreadsheet gets plain numbers so they can be
 * added up; the PDF gets them written out (£1,250, 4 min 10 sec).
 */
final class ReportTables
{
    private function __construct(private bool $forSpreadsheet) {}

    /**
     * @param  array<string, mixed>  $data  from Dashboard::build()
     * @return list<array{key: string, section: string, title: string, headers: list<string>, rows: list<list<string|int|float>>}>
     */
    public static function from(array $data, bool $forSpreadsheet): array
    {
        return (new self($forSpreadsheet))->tables($data);
    }

    public const SECTIONS = [
        'all' => 'Everything',
        'visitors' => 'Website visitors',
        'marketing' => 'Homes and enquiries',
        'finance' => 'Money',
        'maintenance' => 'Repairs and complaints',
    ];

    private function tables(array $d): array
    {
        $t = [];
        $add = function (string $key, string $section, string $title, array $headers, iterable $rows) use (&$t) {
            $rows = collect($rows)->values()->all();
            if ($rows !== []) {
                $t[] = compact('key', 'section', 'title', 'headers', 'rows');
            }
        };

        $cards = array_merge($d['visitors']['cards'] ?? [], $d['finance']['cards'] ?? [], $d['maintenance']['cards'] ?? []);
        $add('summary', 'summary', 'Summary figures', ['Figure', 'This period', 'Period before', 'Change'],
            array_map(fn ($c) => [$this->unitLabel($c['label'], $c['format']), $this->value($c['value'], $c['format']), $this->value($c['previous'], $c['format']), $c['change'] === null ? '' : ($c['change'] > 0 ? '+' : '').$c['change'].'%'], $cards));

        if ($v = $d['visitors'] ?? null) {
            $add('trend', 'visitors', 'Visits over time', ['When', 'Visits', 'Page views'],
                array_map(fn ($label, $visits, $views) => [$label, $visits, $views], $v['series']['long'], $v['series']['visits'], $v['series']['views']));
            $add('pages', 'visitors', 'Most visited pages', ['Page', 'Address', 'Views', 'Visitors', 'Average time'],
                array_map(fn ($p) => [$p['label'], $p['path'], $p['views'], $p['visitors'], $this->seconds($p['avgSeconds'])], $v['pages']));
            $add('least', 'visitors', 'Least visited listings and area guides', ['Page', 'Address', 'Views'],
                array_map(fn ($p) => [$p['label'], $p['path'], $p['views']], $v['leastPages']));
            $add('sources', 'visitors', 'Where visits came from', ['Source', 'Visits', 'Share'],
                array_map(fn ($r) => [$r['label'], $r['visits'], $this->pct($r['share'])], $v['channels']));
            $add('referrers', 'visitors', 'Websites that sent visitors', ['Website', 'Type', 'Visits'],
                array_map(fn ($r) => [$r['label'], $r['group'] ?? '', $r['visits']], array_filter($v['referrers'], fn ($r) => $r['key'] !== 'other')));
            $add('devices', 'visitors', 'Devices', ['Device', 'Visits', 'Share'], array_map(fn ($r) => [$r['label'], $r['visits'], $this->pct($r['share'])], $v['devices']));
            $add('systems', 'visitors', 'Phone and computer systems', ['System', 'Visits', 'Share'], array_map(fn ($r) => [$r['label'], $r['visits'], $this->pct($r['share'])], $v['systems']));
            $add('browsers', 'visitors', 'Web browsers', ['Browser', 'Visits', 'Share'], array_map(fn ($r) => [$r['label'], $r['visits'], $this->pct($r['share'])], $v['browsers']));
            $add('countries', 'visitors', 'Countries', ['Country', 'Visits', 'Share'], array_map(fn ($r) => [$r['label'], $r['visits'], $this->pct($r['share'])], $v['countries']));
            $add('cities', 'visitors', 'Towns and cities (approximate)', ['Place', 'Visits'], array_map(fn ($r) => [$r['label'], $r['visits']], $v['cities']));
            $add('weekdays', 'visitors', 'Busiest days', ['Day', 'Average visits a day'], array_map(fn ($r) => [$r['label'], $r['average']], $v['weekdays']));
        }

        if ($m = $d['marketing'] ?? null) {
            $add('homes', 'marketing', 'Homes', ['Home', 'Area', 'Views', 'Visitors', 'Photo gallery opened', 'Map used', 'Enquiries', 'Viewings booked', 'New tenancies', 'Direct bookings', 'Enquiries per 100 visitors'],
                array_map(fn ($h) => [$h['name'], $h['area'] ?? '', $h['views'], $h['visitors'], $h['gallery'], $h['map'], $h['enquiries'], $h['viewings'], $h['tenancies'], $h['bookings'], $h['conversion'] ?? ''], $m['homes']));
            $add('rooms', 'marketing', 'Rooms', ['Room', 'Home', 'Rent a month', 'Availability', 'Views', 'Enquiries', 'Viewings booked', 'Enquiries per 100 visitors'],
                array_map(fn ($r) => [$r['name'], $r['home'], $this->money($r['rent']), $r['availability'], $r['views'], $r['enquiries'], $r['viewings'], $r['conversion'] ?? ''], $m['rooms']));
            $add('funnel', 'marketing', 'From enquiry to tenancy', ['Step', 'Number', 'Share of the step before'],
                array_map(fn ($s) => [$s['label'], $s['count'], $s['rate'] === null ? '' : $this->pct($s['rate'])], array_merge($m['funnel']['longTerm'], $m['funnel']['shortStay'])));
            $add('enquirySources', 'marketing', 'Where enquiries came from', ['Source', 'Enquiries', 'Share'],
                array_map(fn ($r) => [$r['label'], $r['count'], $this->pct($r['share'])], $m['sources']));
            $add('areas', 'marketing', 'Areas', ['Area', 'Homes', 'Views', 'Enquiries'], array_map(fn ($r) => [$r['label'], $r['homes'], $r['views'], $r['enquiries']], $m['locations']['areas']));
            $add('prices', 'marketing', 'Monthly rents people looked at', ['Rent', 'Listings', 'Views', 'Enquiries'], array_map(fn ($r) => [$r['label'], $r['listings'], $r['views'], $r['enquiries']], $m['prices']));
            $add('underperforming', 'marketing', 'Listings that could do better', ['Listing', 'Views', 'Enquiries', 'Why', 'Something to try'],
                array_map(fn ($r) => [$r['name'], $r['views'], $r['enquiries'], $r['reason'], $r['tip']], $m['underperforming']));
        }

        if ($f = $d['finance'] ?? null) {
            $add('months', 'finance', 'Money by month', ['Month', 'Rent', 'Short stays', 'Costs', 'Profit before mortgage', 'Rent due', 'Rent collected'],
                array_map(fn ($r) => [$r['long'], $this->money($r['rent']), $this->money($r['stays']), $this->money($r['costs']), $this->money($r['net']), $this->money($r['rentDue']), $r['collected'] === null ? '' : $this->pct($r['collected'])], $f['months']));
            $add('years', 'finance', 'Money by year', ['Year', 'Rent', 'Short stays', 'Costs', 'Profit before mortgage'],
                array_map(fn ($r) => [$r['label'], $this->money($r['rent']), $this->money($r['stays']), $this->money($r['costs']), $this->money($r['net'])], $f['years']));
            $add('byHome', 'finance', 'Money by home', ['Home', 'Money in', 'Costs', 'Profit before mortgage', 'Time let'],
                array_map(fn ($r) => [$r['name'], $this->money($r['income']), $this->money($r['costs']), $this->money($r['net']), $r['occupancy'] === null ? '' : $this->pct($r['occupancy'])], $f['byHome']));
            $add('arrears', 'finance', 'Rent owed today', ['Tenant', 'Room or home', 'Owed', 'Days overdue'],
                array_map(fn ($r) => [$r['name'] ?? '', $r['place'], $this->money($r['balance']), $r['daysOverdue']], $f['arrears']['list']));
            $add('categories', 'finance', 'Costs by type', ['Cost', 'Amount', 'Share'], array_map(fn ($r) => [$r['label'], $this->money($r['amount']), $this->pct($r['share'])], $f['categories']));
            $add('occupancy', 'finance', 'How full each room and home was', ['Room or home', 'Days let', 'Days empty', 'Time let', 'Rent lost (about)'],
                array_map(fn ($r) => [$r['name'], $r['occupiedDays'], $r['emptyDays'], $this->pct($r['rate']), $this->money($r['lostRent'])], $f['occupancy']['units']));
            $add('forecast', 'finance', 'The next six months (expected)', ['Month', 'Rent from current tenancies', 'Short stays booked', 'Extra if empty rooms are let'],
                array_map(fn ($r) => [$r['long'], $this->money($r['rent']), $this->money($r['stays']), $this->money($r['possible'])], $f['forecast']['months']));
            $add('lets', 'finance', 'Rooms and homes against short stays', ['Type', 'Money in', 'Rooms or homes', 'Time let', 'Money in a month for each'],
                array_map(fn ($r) => [$r['label'], $this->money($r['income']), $r['units'], $r['occupancy'] === null ? '' : $this->pct($r['occupancy']), $r['perUnitMonth'] === null ? '' : $this->money($r['perUnitMonth'])], [$f['lets']['long'], $f['lets']['short']]));
        }

        if ($r = $d['maintenance'] ?? null) {
            $add('problems', 'maintenance', 'Most common problems', ['Problem', 'Repair or complaint', 'Times reported', 'Cost'],
                array_map(fn ($c) => [$c['label'], ucfirst($c['kind']), $c['count'], $c['cost'] === null ? '' : $this->money($c['cost'])], $r['categories']));
            $add('priorities', 'maintenance', 'Speed by priority', ['Priority', 'Target to reply (hours)', 'Reported', 'Average reply (hours)', 'Average fix (days)', 'Replied on time'],
                array_map(fn ($p) => [$p['label'], $p['target'], $p['reported'], $p['response'] ?? '', $p['fix'] ?? '', $p['onTime'] === null ? '' : $this->pct($p['onTime'])], $r['priorities']));
            $add('contractors', 'maintenance', 'Tradespeople', ['Name', 'Trade', 'Jobs', 'Finished', 'Average fix (days)', 'Replied on time', 'Spent'],
                array_map(fn ($c) => [$c['name'], $c['trade'] ?? '', $c['jobs'], $c['finished'], $c['fixDays'] ?? '', $c['onTime'] === null ? '' : $this->pct($c['onTime']), $c['spend'] === null ? '' : $this->money($c['spend'])], $r['contractors']));
            if ($r['costs']) {
                $years = $r['costs']['years'];
                $add('upkeep', 'maintenance', 'Upkeep costs by home', ['Home', ...$years],
                    array_map(fn ($h) => [$h['name'], ...array_map(fn ($v) => $this->money($v), array_values($h['years']))], $r['costs']['homes']));
            }
            $add('oldest', 'maintenance', 'Oldest open jobs', ['Job', 'Home', 'Priority', 'Days open'],
                array_map(fn ($o) => [$o['title'], $o['home'] ?? '', $o['priority'], $o['days']], $r['oldest']));
        }

        return $t;
    }

    /** In the spreadsheet the numbers are bare, so the unit goes in the label. */
    private function unitLabel(string $label, string $format): string
    {
        if (! $this->forSpreadsheet) {
            return $label;
        }

        return match ($format) {
            'money' => $label.' (£)',
            'duration' => $label.' (seconds)',
            'hours' => $label.' (hours)',
            'days' => $label.' (days)',
            default => $label,
        };
    }

    private function value(int|float|null $value, string $format): string|int|float
    {
        if ($value === null) {
            return '';
        }

        return match ($format) {
            'money' => $this->money((int) $value),
            'percent' => $this->pct((float) $value),
            'duration' => $this->seconds((int) $value),
            'hours' => $this->forSpreadsheet ? $value : Labels::number($value, 1).' hours',
            'days' => $this->forSpreadsheet ? $value : Labels::number($value, 1).' days',
            'decimal' => $this->forSpreadsheet ? $value : Labels::number($value, 1),
            default => $this->forSpreadsheet ? $value : Labels::number($value),
        };
    }

    private function money(?int $pence): string|float
    {
        if ($pence === null) {
            return '';
        }

        return $this->forSpreadsheet ? round($pence / 100, 2) : Money::format($pence, false);
    }

    private function pct(float $value): string
    {
        return Labels::percent($value, fmod($value, 1.0) === 0.0 ? 0 : 1);
    }

    private function seconds(?int $seconds): string|int
    {
        if ($seconds === null) {
            return '';
        }

        return $this->forSpreadsheet ? $seconds : Labels::duration($seconds);
    }
}
