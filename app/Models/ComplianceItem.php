<?php

namespace App\Models;

use App\Support\Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ComplianceItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'done_on' => 'date',
            'expires_on' => 'date',
            'not_needed' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    /** ok | due_soon | overdue | missing | not_needed */
    public function state(): string
    {
        return self::stateFor($this->exists ? $this : null, $this->type);
    }

    public static function stateFor(?self $item, string $type): string
    {
        if ($item?->not_needed) {
            return 'not_needed';
        }
        if (! $item || (! $item->done_on && ! $item->expires_on)) {
            return 'missing';
        }

        $months = Catalog::COMPLIANCE[$type]['months'] ?? null;
        if ($months === null) {
            return 'ok';                       // a one-off, like the lease permission
        }

        $expires = $item->expires_on ?? $item->done_on?->addMonths($months);
        if (! $expires) {
            return 'missing';
        }

        $today = CarbonImmutable::today();
        if ($expires->lt($today)) {
            return 'overdue';
        }

        return $expires->lte($today->addDays(Catalog::DUE_SOON_DAYS)) ? 'due_soon' : 'ok';
    }
}
