<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_favourite' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    public function displayName(): string
    {
        return $this->company ? $this->name.' ('.$this->company.')' : $this->name;
    }
}
