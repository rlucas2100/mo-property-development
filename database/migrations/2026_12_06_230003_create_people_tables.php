<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Plumbers, electricians, the council, the freeholder, insurers...
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);                   // contractor, council, freeholder, insurer, utility, agent, professional, other
            $table->string('trade', 60)->nullable();      // plumber, electrician, gas engineer...
            $table->string('name', 120);
            $table->string('company', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('website', 200)->nullable();
            $table->string('reference', 80)->nullable();  // Gas Safe number, account number...
            $table->text('notes')->nullable();
            $table->boolean('is_favourite')->default(false);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 80);
            $table->string('last_name', 80)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('emergency_name', 120)->nullable();
            $table->string('emergency_phone', 40)->nullable();
            $table->date('right_to_rent_checked_on')->nullable();
            $table->date('right_to_rent_expires_on')->nullable();   // time-limited permission: check again before this
            $table->text('notes')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('other_tenants', 255)->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();                     // only once someone has given notice
            $table->string('status', 20)->default('active');         // upcoming, active, ending, ended
            $table->unsignedInteger('rent_amount');                  // pence per period
            $table->string('rent_frequency', 10)->default('monthly');
            $table->unsignedTinyInteger('rent_due_day')->default(1); // 1-28 (monthly) or 1-7, Monday = 1 (weekly)
            $table->boolean('bills_included')->default(true);
            $table->unsignedInteger('deposit_amount')->nullable();
            $table->date('deposit_received_on')->nullable();
            $table->string('deposit_scheme', 30)->nullable();        // dps, tds, mydeposits
            $table->string('deposit_reference', 80)->nullable();
            $table->date('deposit_protected_on')->nullable();
            $table->date('prescribed_info_served_on')->nullable();
            $table->date('info_sheet_served_on')->nullable();        // Renters' Rights Act information sheet / written terms
            $table->date('gas_cert_served_on')->nullable();
            $table->date('epc_served_on')->nullable();
            $table->date('eicr_served_on')->nullable();
            $table->date('last_rent_increase_on')->nullable();
            $table->date('notice_received_on')->nullable();
            // The tenant's private link: the token is stored encrypted (so it can be copied again)
            // and looked up by its hash.
            $table->text('portal_token')->nullable();
            $table->string('portal_token_hash', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenancies');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('contacts');
    }
};
