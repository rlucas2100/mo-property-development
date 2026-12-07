<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 40)->nullable()->after('email');
            // Reading settings (font, text size, spacing, colours): see App\Support\Reading.
            $table->json('preferences')->nullable()->after('remember_token');
            $table->timestamp('last_seen_at')->nullable();
        });

        // Texts and switches Mohit edits in Admin > Settings (brand name, phone, office hours...).
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'preferences', 'last_seen_at']);
        });
    }
};
