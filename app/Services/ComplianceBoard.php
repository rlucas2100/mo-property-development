<?php

namespace App\Services;

use App\Models\ComplianceItem;
use App\Models\Property;
use App\Support\Catalog;
use Illuminate\Support\Collection;

/** Certificates and checks for every home, with a traffic-light state each. */
class ComplianceBoard
{
    /** @param Collection<int, Property> $properties */
    public function build(Collection $properties): array
    {
        $properties->loadMissing('compliance');

        return $properties->map(function (Property $property) {
            $byType = $property->compliance->keyBy('type');
            $rows = [];

            foreach ($property->requiredCompliance() as $type) {
                $rows[] = $this->row($property, $type, $byType->get($type));
            }
            // Anything recorded that isn't on the required list (e.g. an optional PAT test).
            foreach ($byType as $type => $item) {
                if (! in_array($type, $property->requiredCompliance(), true) && isset(Catalog::COMPLIANCE[$type])) {
                    $rows[] = $this->row($property, $type, $item, false);
                }
            }

            return [
                'property' => ['id' => $property->id, 'name' => $property->name, 'slug' => $property->slug],
                'items' => $rows,
                'counts' => collect($rows)->countBy('state')->all(),
            ];
        })->values()->all();
    }

    public function row(Property $property, string $type, ?ComplianceItem $item, bool $required = true): array
    {
        $meta = Catalog::COMPLIANCE[$type];
        $expires = $item?->expires_on ?? ($item?->done_on && $meta['months'] ? $item->done_on->addMonths($meta['months']) : null);

        return [
            'id' => $item?->id,
            'type' => $type,
            'label' => $meta['label'],
            'short' => $meta['short'],
            'required' => $required,
            'state' => ComplianceItem::stateFor($item, $type),
            'done_on' => $item?->done_on?->toDateString(),
            'expires_on' => $expires?->toDateString(),
            'reference' => $item?->reference,
            'notes' => $item?->notes,
            'not_needed' => (bool) $item?->not_needed,
            'property_id' => $property->id,
        ];
    }

    /** Totals across every home, for the dashboard. */
    public function totals(Collection $properties): array
    {
        $counts = ['ok' => 0, 'due_soon' => 0, 'overdue' => 0, 'missing' => 0];
        $urgent = [];

        foreach ($this->build($properties) as $home) {
            foreach ($home['items'] as $row) {
                if (isset($counts[$row['state']])) {
                    $counts[$row['state']]++;
                }
                if (in_array($row['state'], ['overdue', 'due_soon', 'missing'], true) && $row['required']) {
                    $urgent[] = $row + ['property' => $home['property']['name']];
                }
            }
        }

        $order = ['overdue' => 0, 'missing' => 1, 'due_soon' => 2];
        usort($urgent, fn ($a, $b) => [$order[$a['state']], $a['expires_on'] ?? ''] <=> [$order[$b['state']], $b['expires_on'] ?? '']);

        return ['counts' => $counts, 'urgent' => array_slice($urgent, 0, 8)];
    }
}
