<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One text message alert to a member of staff (see App\Services\Sms\Texts). */
class SmsMessage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'urgent' => 'boolean',
            'send_after' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
