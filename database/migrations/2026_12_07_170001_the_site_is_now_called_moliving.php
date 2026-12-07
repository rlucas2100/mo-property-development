<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
| The site's new name. A site set up before the change, such as the live one,
| may have saved the old name in Admin > Settings: this swaps it wherever the
| saved texts still use it. A different name chosen in Settings is kept.
*/
return new class extends Migration
{
    public const OLD_NAME = 'Tyrian Homes';

    public const NEW_NAME = 'MoLiving';

    public function up(): void
    {
        foreach (DB::table('settings')->get(['key', 'value']) as $setting) {
            $value = json_decode((string) $setting->value, true);
            if (! is_string($value) || ! str_contains($value, self::OLD_NAME)) {
                continue;
            }

            DB::table('settings')->where('key', $setting->key)->update([
                'value' => json_encode(str_replace(self::OLD_NAME, self::NEW_NAME, $value)),
                'updated_at' => now(),
            ]);
        }

        Cache::forget('site-settings');
    }

    public function down(): void
    {
        // Nothing to put back: the old name isn't used any more.
    }
};
