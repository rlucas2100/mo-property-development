<?php

namespace App\Services\Analytics;

use App\Support\Money;

/**
 * Short, plain sentences about the most important figures, so the dashboard
 * can be understood without reading the charts. Each one says whether it is
 * good news, worth knowing, or needs attention (in words as well as colour).
 */
final class Insights
{
    /**
     * @param  array<string, mixed>  $sections  the built dashboard sections
     * @return list<array{tone: string, section: string, text: string}>
     */
    public static function from(array $sections, Period $period): array
    {
        $out = [];
        $compared = $period->comparisonLabel();

        if ($v = $sections['visitors'] ?? null) {
            $cards = collect($v['cards'])->keyBy('key');
            $visits = $cards['visits'];
            if ($visits['value'] > 0) {
                $change = $visits['change'];
                $out[] = [
                    'tone' => $change === null ? 'neutral' : ($change >= 5 ? 'good' : ($change <= -15 ? 'attention' : 'neutral')),
                    'section' => 'visitors',
                    'text' => self::sentence(Labels::number($visits['value']).' '.strtolower($visits['label']).' and '.Labels::number($cards['views']['value']).' page views'
                        .($change !== null ? ', '.self::upDown($change).' on '.$compared : '')),
                ];

                if ($top = collect($v['channels'])->firstWhere(fn ($c) => $c['key'] !== 'other')) {
                    $out[] = ['tone' => 'neutral', 'section' => 'visitors', 'text' => 'Most visits came from '.lcfirst($top['label']).' ('.Labels::percent($top['share']).').'];
                }
                if ($phone = collect($v['devices'])->firstWhere('key', 'mobile')) {
                    $out[] = ['tone' => 'neutral', 'section' => 'visitors', 'text' => Labels::percent($phone['share']).' of visits were on a phone, so check new photos and text on a phone first.'];
                }
                if ($v['peak']['day'] && $v['peak']['hourLabel']) {
                    $out[] = ['tone' => 'neutral', 'section' => 'visitors', 'text' => 'The busiest day is '.$v['peak']['day'].', and the busiest time is '.$v['peak']['hourLabel'].'. A good time to post new listings.'];
                }
            } else {
                $out[] = ['tone' => 'neutral', 'section' => 'visitors', 'text' => 'No visits recorded in this period yet. Only people who say yes to statistics are counted.'];
            }
            if (($v['consent']['rate'] ?? null) !== null && $v['consent']['answers'] >= 10) {
                $out[] = ['tone' => 'neutral', 'section' => 'visitors', 'text' => Labels::percent($v['consent']['rate']).' of visitors said yes to statistics, so the real number of visitors is higher than shown.'];
            }
        }

        if ($m = $sections['marketing'] ?? null) {
            $top = collect($m['homes'])->sortByDesc('views')->first();
            if ($top && $top['views'] > 0) {
                $out[] = ['tone' => 'good', 'section' => 'marketing', 'text' => 'The most viewed home was '.$top['name'].': '.Labels::number($top['views']).' views and '.self::count($top['enquiries'], 'enquiry', 'enquiries').'.'];
            }
            $topRoom = collect($m['rooms'])->first();
            if ($topRoom && $topRoom['views'] > 0) {
                $out[] = ['tone' => 'neutral', 'section' => 'marketing', 'text' => 'The most viewed room was '.$topRoom['home'].', '.$topRoom['name'].' ('.Labels::number($topRoom['views']).' views).'];
            }
            $f = $m['funnel'];
            [$enquiries, $viewings, $done, $tenancies] = array_column($f['longTerm'], 'count');
            if ($enquiries > 0) {
                $out[] = ['tone' => 'neutral', 'section' => 'marketing', 'text' => self::count($enquiries, 'enquiry', 'enquiries').' about renting led to '
                    .self::count($viewings, 'viewing', 'viewings').' booked and '.self::count($tenancies, 'new tenancy', 'new tenancies').'.'
                    .(($f['enquiryToViewing'] ?? 0) > 0 ? ' About '.self::oneIn($f['enquiryToViewing']).' enquiries became a viewing.' : '')];
            }
            foreach (array_slice($m['underperforming'], 0, 2) as $weak) {
                $out[] = ['tone' => 'attention', 'section' => 'marketing', 'text' => $weak['name'].': '.lcfirst($weak['reason']).' '.$weak['tip']];
            }
        }

        if ($f = $sections['finance'] ?? null) {
            $cards = collect($f['cards'])->keyBy('key');
            $income = $cards['income'];
            if ($income['value'] > 0) {
                $out[] = ['tone' => ($income['change'] ?? 0) < -10 ? 'attention' : 'neutral', 'section' => 'finance', 'text' => self::sentence(Money::format($income['value'], false).' came in and '
                    .Money::format($cards['costs']['value'], false).' went out, leaving '.Money::format($cards['net']['value'], false).' before mortgage costs'
                    .($income['change'] !== null ? '. Money in was '.self::upDown($income['change']).' on '.$compared : ''))];
            }
            if ($cards['collected']['value'] !== null) {
                $rate = $cards['collected']['value'];
                $out[] = ['tone' => $rate >= 98 ? 'good' : ($rate < 90 ? 'attention' : 'neutral'), 'section' => 'finance', 'text' => Labels::percent($rate).' of the rent due in this period has been paid.'];
            }
            if ($f['arrears']['count'] > 0) {
                $out[] = ['tone' => 'attention', 'section' => 'finance', 'text' => self::count($f['arrears']['count'], 'tenancy', 'tenancies').' '.($f['arrears']['count'] === 1 ? 'owes' : 'owe').' '.Money::format($f['arrears']['total'], false).' in rent today.'];
            }
            if ($f['occupancy']['rate'] !== null) {
                $lost = $f['occupancy']['lostRent'];
                $out[] = ['tone' => $f['occupancy']['rate'] >= 95 ? 'good' : ($f['occupancy']['rate'] < 85 ? 'attention' : 'neutral'), 'section' => 'finance',
                    'text' => 'Rooms and homes were let '.Labels::percent($f['occupancy']['rate']).' of the time.'.($lost > 0 ? ' Empty weeks cost about '.Money::format($lost, false).' in rent.' : '')];
            }
            if ($f['forecast']['expected'] > 0) {
                $out[] = ['tone' => 'neutral', 'section' => 'finance', 'text' => 'Over the next six months, about '.Money::format($f['forecast']['expected'], false).' is expected from current tenancies and booked stays'
                    .($f['forecast']['possible'] > 0 ? ', and up to '.Money::format($f['forecast']['possible'], false).' more if the empty rooms are let.' : '.')];
            }
        }

        if ($r = $sections['maintenance'] ?? null) {
            $cards = collect($r['cards'])->keyBy('key');
            $open = $cards['open']['value'];
            $out[] = ['tone' => $open === 0 ? 'good' : 'neutral', 'section' => 'maintenance', 'text' => $open === 0
                ? 'There are no open repairs or complaints.'
                : self::count($open, 'repair or complaint is', 'repairs and complaints are').' open'.($cards['fix']['value'] !== null ? ', and jobs took '.Labels::number($cards['fix']['value'], 1).' days to finish on average.' : '.')];
            if ($cards['onTime']['value'] !== null) {
                $rate = $cards['onTime']['value'];
                $out[] = ['tone' => $rate >= 90 ? 'good' : ($rate < 75 ? 'attention' : 'neutral'), 'section' => 'maintenance', 'text' => Labels::percent($rate).' were replied to within the target time.'];
            }
            if ($common = $r['categories'][0] ?? null) {
                $out[] = ['tone' => 'neutral', 'section' => 'maintenance', 'text' => 'The most common problem was '.lcfirst($common['label']).' ('.self::count($common['count'], 'time', 'times').').'];
            }
        }

        return $out;
    }

    private static function upDown(float $change): string
    {
        return match (true) {
            abs($change) < 1 => 'about the same as',
            $change > 0 => 'up '.Labels::percent(abs($change)),
            default => 'down '.Labels::percent(abs($change)),
        };
    }

    private static function count(int $n, string $one, string $many): string
    {
        return Labels::number($n).' '.($n === 1 ? $one : $many);
    }

    /** 33 -> "1 in 3". */
    private static function oneIn(float $percent): string
    {
        if ($percent <= 0) {
            return 'none of the';
        }
        if ($percent >= 75) {
            return Labels::percent($percent).' of';
        }

        return '1 in '.max(1, (int) round(100 / $percent));
    }

    private static function sentence(string $text): string
    {
        $text = ucfirst(trim($text));

        return str_ends_with($text, '.') ? $text : $text.'.';
    }
}
