<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Location pages: London (Clapham Junction & Battersea) and Surrey.
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('region', 20)->index();            // london | surrey
            $table->string('name', 120);
            $table->string('tagline', 200)->nullable();
            $table->text('intro')->nullable();
            $table->json('sections')->nullable();             // [{heading, body}]
            $table->json('facts')->nullable();                // [{label, value}]
            $table->json('transport')->nullable();            // [{name, detail}]
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedTinyInteger('zoom')->default(14);
            $table->string('hero_image', 200)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('name', 160);
            $table->string('headline', 220)->nullable();
            $table->text('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('property_type', 30);              // flat, maisonette, house, cottage, studio
            $table->string('building', 80)->nullable();       // "Former council block", "Semi-detached house"
            $table->string('let_type', 20);                   // rooms, whole, short_stay
            $table->unsignedTinyInteger('bedrooms')->default(1);
            $table->unsignedTinyInteger('bathrooms')->default(1);
            $table->unsignedTinyInteger('receptions')->default(0);
            $table->unsignedSmallInteger('floor_area_sqm')->nullable();
            $table->string('floor_level', 40)->nullable();
            $table->boolean('has_lift')->default(false);
            $table->string('outdoor_space', 80)->nullable();
            $table->string('furnished', 20)->default('furnished');
            $table->boolean('bills_included')->default(false);
            $table->string('bills_note', 200)->nullable();
            $table->string('council', 80)->nullable();
            $table->char('council_tax_band', 1)->nullable();
            $table->char('epc_rating', 1)->nullable();
            $table->boolean('has_gas')->default(true);
            $table->unsignedInteger('rent_pcm')->nullable();          // whole home, in pence
            $table->unsignedInteger('nightly_from')->nullable();      // short stays, in pence
            $table->unsignedSmallInteger('min_nights')->nullable();
            $table->unsignedTinyInteger('max_guests')->nullable();
            $table->date('available_from')->nullable();
            $table->string('availability', 20)->default('available'); // available, let, coming_soon, unavailable

            // The real address: private, only ever shown in the admin.
            $table->string('address_line_1', 160)->nullable();
            $table->string('address_line_2', 160)->nullable();
            $table->string('town', 80)->nullable();
            $table->string('postcode', 12)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();

            // What the public map shows: a nearby point, never the front door.
            $table->string('location_label', 160)->nullable();
            $table->decimal('public_lat', 10, 7)->nullable();
            $table->decimal('public_lng', 10, 7)->nullable();

            $table->string('virtual_tour_url', 300)->nullable();
            $table->string('video_url', 300)->nullable();
            $table->json('features')->nullable();
            $table->json('house_rules')->nullable();
            $table->string('ical_url', 600)->nullable();              // Airbnb's calendar export link
            $table->timestamp('ical_synced_at')->nullable();
            $table->string('listing_url', 300)->nullable();
            $table->string('placeholder_art', 20)->default('block');  // drawing shown until photos arrive
            $table->string('status', 20)->default('draft');           // draft, published, archived
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_sample')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->text('private_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Bedrooms let one by one.
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 80);
            $table->string('name', 120);
            $table->string('room_type', 20)->default('double');       // single, double, ensuite, studio
            $table->unsignedSmallInteger('size_sqm')->nullable();
            $table->string('floor', 40)->nullable();
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->unsignedInteger('rent_pcm');                      // pence
            $table->boolean('bills_included')->default(true);
            $table->string('availability', 20)->default('available'); // available, let, reserved, unavailable
            $table->date('available_from')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['property_id', 'slug']);
        });

        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->morphs('photoable');
            $table->string('file', 64);                // random base name; files are <file>-<width>.<format>
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->json('sizes');                     // widths made, e.g. [480, 960, 1600]
            $table->string('format', 8)->default('webp');
            $table->string('colour', 9)->nullable();   // average colour, shown while loading
            $table->string('alt', 250)->nullable();
            $table->string('caption', 250)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Things nearby: stations, parks, shops, landmarks.
        Schema::create('places', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('category', 30);
            $table->string('detail', 255)->nullable();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('url', 300)->nullable();
            $table->boolean('is_highlight')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
        Schema::dropIfExists('photos');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('areas');
    }
};
