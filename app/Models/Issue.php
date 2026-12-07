<?php

namespace App\Models;

use App\Support\Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A repair or a complaint (`kind`). */
class Issue extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'hazard' => 'boolean',
            'reported_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'respond_by' => 'datetime',
            'scheduled_for' => 'datetime',
            'resolved_at' => 'datetime',
            'is_sample' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Issue $issue) {
            $issue->reported_at ??= CarbonImmutable::now();
            $issue->reference ??= self::nextReference($issue->kind);
            $issue->respond_by ??= self::respondBy($issue->priority ?? 'routine', CarbonImmutable::parse($issue->reported_at));
        });
    }

    /** R-0042 for repairs, C-0007 for complaints. */
    public static function nextReference(string $kind): string
    {
        $prefix = $kind === 'complaint' ? 'C' : 'R';
        $last = self::query()->where('reference', 'like', $prefix.'-%')->orderByDesc('id')->value('reference');
        $number = $last ? ((int) substr($last, 2)) + 1 : 1;

        return $prefix.'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    public static function respondBy(string $priority, CarbonImmutable $from): CarbonImmutable
    {
        $hours = (int) (setting('response_targets')[$priority] ?? 336);

        return $from->addHours($hours);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(IssueUpdate::class)->latest()->latest('id');
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'photoable')->orderBy('sort_order')->orderBy('id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', Catalog::OPEN_ISSUE_STATUSES);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, Catalog::OPEN_ISSUE_STATUSES, true);
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->respond_by && $this->respond_by->isPast() && ! $this->acknowledged_at;
    }

    public function categoryLabel(): string
    {
        return Catalog::label($this->kind === 'complaint' ? Catalog::COMPLAINT_CATEGORIES : Catalog::REPAIR_CATEGORIES, $this->category);
    }
}
