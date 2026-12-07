<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * For a laptop: `php artisan migrate --seed`. Adds the roles, the starter
 * content, two owner accounts (passwords printed once) and the sample data.
 * The live site doesn't use this: its first visit to /setup does the same.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesSeeder::class);
        $this->call(ContentSeeder::class);

        foreach (['Ryan' => env('SEED_RYAN_EMAIL', 'ryan@example.com'), 'Mohit' => env('SEED_MOHIT_EMAIL', 'mohit@example.com')] as $name => $email) {
            if (User::query()->where('email', $email)->exists()) {
                continue;
            }
            $password = Str::password(16, symbols: false);
            User::query()->create(['name' => $name, 'email' => $email, 'password' => $password])->assignRole('owner');
            $this->command?->info("Sign in as {$email} with the password {$password}");
        }

        $this->call(SampleDataSeeder::class);
    }
}
