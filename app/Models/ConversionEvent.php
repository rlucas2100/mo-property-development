<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A step towards letting: an enquiry, a viewing, a tenancy or a booking. */
class ConversionEvent extends Model
{
    public const STAGES = [
        'enquiry' => 'Enquiries',
        'viewing_booked' => 'Viewings booked',
        'viewing_done' => 'Viewings done',
        'tenancy_started' => 'Tenancies started',
        'booking_confirmed' => 'Direct bookings',
    ];

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'is_sample' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
