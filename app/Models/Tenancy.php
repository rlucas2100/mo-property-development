<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Tenancy extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['portal_token', 'portal_token_hash'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'deposit_received_on' => 'date',
            'deposit_protected_on' => 'date',
            'prescribed_info_served_on' => 'date',
            'info_sheet_served_on' => 'date',
            'gas_cert_served_on' => 'date',
            'epc_served_on' => 'date',
            'eicr_served_on' => 'date',
            'last_rent_increase_on' => 'date',
            'notice_received_on' => 'date',
            'bills_included' => 'boolean',
            'is_sample' => 'boolean',
            'portal_token' => 'encrypted',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class)->orderBy('due_on');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class)->latest('reported_at');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->whereIn('status', ['active', 'ending']);
    }

    /** "Room 2, The Junction Flat" or "The Semi". */
    public function placeName(): string
    {
        return $this->room ? $this->room->name.', '.$this->property->name : $this->property->name;
    }

    /**
     * A new private link for the tenant (to report problems and see progress).
     * Returns the plain token once; it is stored encrypted and found by its hash.
     */
    public function issuePortalToken(): string
    {
        $token = Str::random(40);
        $this->forceFill([
            'portal_token' => $token,
            'portal_token_hash' => hash('sha256', $token),
        ])->save();

        return $token;
    }

    public function portalUrl(): ?string
    {
        return $this->portal_token ? route('tenant.portal', ['token' => $this->portal_token]) : null;
    }

    public static function findByPortalToken(string $token): ?self
    {
        if (strlen($token) !== 40) {
            return null;
        }

        return self::query()->where('portal_token_hash', hash('sha256', $token))
            ->whereIn('status', ['upcoming', 'active', 'ending'])->first();
    }

    /**
     * Under the Renters' Rights Act rent can rise once a year, using a Section 13
     * notice (Form 4A) with at least two months' notice. The earliest date a new
     * rent could start: a year after the tenancy began or the last rise.
     */
    public function earliestRentIncrease(): CarbonImmutable
    {
        $from = CarbonImmutable::parse($this->last_rent_increase_on ?? $this->starts_on);
        $yearOn = $from->addYear();
        $withNotice = CarbonImmutable::today()->addMonths(2);

        return $yearOn->greaterThan($withNotice) ? $yearOn : $withNotice;
    }

    /** Deposits must be protected within 30 days of receiving them. */
    public function depositDeadline(): ?CarbonImmutable
    {
        return $this->deposit_received_on ? CarbonImmutable::parse($this->deposit_received_on)->addDays(30) : null;
    }

    /** What still needs doing for this tenancy, in plain words. */
    public function checklist(): array
    {
        $items = [
            ['key' => 'info_sheet', 'label' => "Renters' Rights Act information sheet or written terms given", 'done' => (bool) $this->info_sheet_served_on, 'date' => $this->info_sheet_served_on?->toDateString()],
        ];

        if ($this->deposit_amount) {
            $items[] = ['key' => 'deposit', 'label' => 'Deposit protected in a government scheme (within 30 days)', 'done' => (bool) $this->deposit_protected_on, 'date' => $this->deposit_protected_on?->toDateString(), 'due' => $this->depositDeadline()?->toDateString()];
            $items[] = ['key' => 'prescribed', 'label' => 'Deposit "prescribed information" given to the tenant', 'done' => (bool) $this->prescribed_info_served_on, 'date' => $this->prescribed_info_served_on?->toDateString()];
        }

        $items[] = ['key' => 'right_to_rent', 'label' => 'Right to rent checked', 'done' => (bool) $this->tenant?->right_to_rent_checked_on, 'date' => $this->tenant?->right_to_rent_checked_on?->toDateString()];

        if ($this->property?->has_gas) {
            $items[] = ['key' => 'gas', 'label' => 'Gas safety certificate given', 'done' => (bool) $this->gas_cert_served_on, 'date' => $this->gas_cert_served_on?->toDateString()];
        }
        $items[] = ['key' => 'eicr', 'label' => 'Electrical safety report (EICR) given', 'done' => (bool) $this->eicr_served_on, 'date' => $this->eicr_served_on?->toDateString()];

        if ($this->property?->let_type !== 'rooms') {
            $items[] = ['key' => 'epc', 'label' => 'Energy certificate (EPC) given', 'done' => (bool) $this->epc_served_on, 'date' => $this->epc_served_on?->toDateString()];
        }

        return $items;
    }
}
