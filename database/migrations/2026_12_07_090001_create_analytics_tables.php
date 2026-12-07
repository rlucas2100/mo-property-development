<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visitor statistics (only for people who agree to them), rolled up daily so
 * the raw rows can be deleted after a while, plus the steps from enquiry to
 * tenancy. No IP addresses and no exact locations are ever stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                     // page_view, engagement, gallery, map, tour, enquiry_start
            $table->timestamp('occurred_at');
            $table->string('path', 255);
            $table->string('route_name', 60)->nullable();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->char('visitor', 32)->nullable();        // a one-way code made from a random cookie, never a name
            $table->char('session', 32)->nullable();
            $table->boolean('is_landing')->default(false);  // the first page of a visit
            $table->string('channel', 20)->nullable();      // direct, search, listing, social, referral, email, campaign, internal
            $table->string('referrer', 120)->nullable();    // the other website's name only, never the full address
            $table->string('utm_source', 60)->nullable();
            $table->string('utm_medium', 60)->nullable();
            $table->string('utm_campaign', 60)->nullable();
            $table->string('device', 10)->nullable();       // mobile, tablet, desktop
            $table->string('os', 20)->nullable();
            $table->string('browser', 24)->nullable();
            $table->char('country', 2)->nullable();
            $table->string('region', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->decimal('lat', 5, 1)->nullable();        // the town's centre, to about 10 km
            $table->decimal('lng', 5, 1)->nullable();
            $table->unsignedInteger('value')->nullable();   // seconds spent on the page, for engagement
            $table->boolean('is_sample')->default(false);

            $table->index(['occurred_at', 'type']);
            $table->index(['property_id', 'occurred_at']);
            $table->index('visitor');
        });

        Schema::create('analytics_daily_statistics', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('dimension', 20);                // total, page, landing, channel, referrer, country, region, city, device, os, browser, hour
            $table->string('key', 191)->default('');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('engaged_seconds')->default(0);
            $table->unsignedInteger('engagements')->default(0);
            $table->decimal('lat', 5, 1)->nullable();
            $table->decimal('lng', 5, 1)->nullable();
            $table->boolean('is_sample')->default(false);

            $table->unique(['date', 'dimension', 'key', 'is_sample'], 'analytics_daily_unique');
            $table->index(['dimension', 'date']);
        });

        Schema::create('property_statistics', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('room_id')->default(0);    // 0 = the home as a whole
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('gallery_opens')->default(0);
            $table->unsignedInteger('map_uses')->default(0);
            $table->unsignedInteger('tour_opens')->default(0);
            $table->unsignedInteger('enquiry_starts')->default(0);
            $table->unsignedInteger('engaged_seconds')->default(0);
            $table->unsignedInteger('engagements')->default(0);
            $table->boolean('is_sample')->default(false);

            // Enquiries, viewings and tenancies are counted from conversion_events.
            $table->unique(['date', 'property_id', 'room_id', 'is_sample'], 'property_statistics_unique');
        });

        Schema::create('conversion_events', function (Blueprint $table) {
            $table->id();
            $table->string('stage', 20);                    // enquiry, viewing_booked, viewing_done, tenancy_started, booking_confirmed
            $table->string('enquiry_type', 20)->nullable();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');              // the viewing, tenancy or booking
            $table->string('channel', 20)->nullable();      // where the person first came from, if they agreed to statistics
            $table->string('referrer', 120)->nullable();
            $table->unsignedInteger('value')->nullable();   // monthly rent or booking total, in pence
            $table->timestamp('occurred_at');
            $table->boolean('is_sample')->default(false);

            $table->index(['stage', 'occurred_at']);
        });

        // A record of each cookie choice, to show consent was given (no IP, no name).
        Schema::create('cookie_preferences', function (Blueprint $table) {
            $table->id();
            $table->uuid('consent_id')->index();
            $table->boolean('analytics')->default(false);
            $table->string('action', 20);                   // accept_all, reject_optional, custom, withdraw
            $table->string('policy_version', 20);
            $table->string('page', 160)->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Which enquiry a tenancy came from, so enquiry -> viewing -> tenancy can be measured.
        Schema::table('tenancies', function (Blueprint $table) {
            $table->foreignId('enquiry_id')->nullable()->after('room_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('enquiry_id');
        });
        Schema::dropIfExists('cookie_preferences');
        Schema::dropIfExists('conversion_events');
        Schema::dropIfExists('property_statistics');
        Schema::dropIfExists('analytics_daily_statistics');
        Schema::dropIfExists('analytics_events');
    }
};
