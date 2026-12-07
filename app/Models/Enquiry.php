<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enquiry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'move_in_on' => 'date',
            'check_in' => 'date',
            'check_out' => 'date',
            'preferred_times' => 'array',
            'is_sample' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function viewings(): HasMany
    {
        return $this->hasMany(Viewing::class);
    }
}
