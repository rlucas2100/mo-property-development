<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a tenant owes: rent for each period (made automatically) and anything added by hand.
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('rent');     // rent, fee, damage, utilities, other
            $table->string('description', 160);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->date('due_on')->index();
            $table->unsignedInteger('amount');
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->unique(['tenancy_id', 'kind', 'period_start']);
        });

        // Short stays (Airbnb, direct bookings) and dates blocked off.
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20)->default('direct');    // airbnb, booking, direct, other
            $table->string('status', 20)->default('confirmed');   // enquiry, confirmed, cancelled, blocked
            $table->string('guest_name', 120)->nullable();
            $table->string('guest_email', 190)->nullable();
            $table->string('guest_phone', 40)->nullable();
            $table->unsignedTinyInteger('guests')->nullable();
            $table->date('check_in')->index();
            $table->date('check_out');
            $table->unsignedInteger('total_amount')->nullable();   // what the guest pays, pence
            $table->unsignedInteger('payout_amount')->nullable();  // what arrives in the bank, pence
            $table->unsignedInteger('cleaning_fee')->nullable();
            $table->boolean('cleaned')->default(false);
            $table->string('external_uid', 255)->nullable();      // from an imported calendar
            $table->string('notes', 500)->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->unique(['property_id', 'external_uid']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount');
            $table->date('paid_on')->index();
            $table->string('method', 20)->default('bank');   // bank, standing_order, cash, card, stripe, platform, other
            $table->string('reference', 120)->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('charges');
    }
};
