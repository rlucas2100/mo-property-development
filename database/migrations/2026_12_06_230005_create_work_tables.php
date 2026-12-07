<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Repairs and complaints share one table: `kind` tells them apart.
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('kind', 20);                           // repair, complaint
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tenancy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();     // the contractor
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 40);
            $table->string('title', 200);
            $table->text('description');
            $table->json('summary')->nullable();                  // the short version
            $table->string('priority', 20)->default('routine');   // emergency, urgent, routine, low
            $table->string('status', 20)->default('new');         // new, acknowledged, scheduled, in_progress, waiting, resolved, closed
            $table->string('source', 20)->default('admin');       // website, tenant_link, text, email, phone, visit, admin
            $table->string('reporter_name', 120)->nullable();
            $table->string('reporter_phone', 40)->nullable();
            $table->string('reporter_email', 190)->nullable();
            $table->string('location', 120)->nullable();          // where in the home
            $table->text('access_notes')->nullable();
            $table->boolean('hazard')->default(false);            // damp and mould, gas, electrics, fire, flooding
            $table->timestamp('reported_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('respond_by')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedInteger('cost_estimate')->nullable();
            $table->unsignedInteger('cost_final')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->index(['kind', 'status']);
        });

        Schema::create('issue_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                           // note, status, tenant, reply
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->boolean('visible_to_tenant')->default(false);
            $table->timestamps();
        });

        // Money going out: bills to pay and money spent (for the accounts and Making Tax Digital).
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('issue_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 40);
            $table->string('description', 200);
            $table->string('supplier', 120)->nullable();
            $table->unsignedInteger('amount');
            $table->date('due_on')->nullable();
            $table->date('paid_on')->nullable()->index();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // Texts, WhatsApps and emails pasted in (the "long essays"), and notes of phone calls.
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);                        // sms, whatsapp, email, phone, letter, website, tenant_link
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('issue_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_name', 120)->nullable();
            $table->string('from_contact', 190)->nullable();
            $table->text('body');
            $table->json('summary')->nullable();                  // {points: [...], ask, source}
            $table->json('signals')->nullable();                  // money, dates, topics found in the text
            $table->string('topic', 30)->nullable();              // repair, money, complaint, notice, question, other
            $table->string('urgency', 10)->default('normal');     // high, normal, low
            $table->string('status', 20)->default('new');         // new, done, archived
            $table->text('reply')->nullable();
            $table->timestamp('received_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // From the website: rooms to rent, viewing requests, short stays, questions.
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                           // rent, viewing, short_stay, general
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->text('message')->nullable();
            $table->date('move_in_on')->nullable();
            $table->json('preferred_times')->nullable();          // viewing slots [{date, part}]
            $table->date('check_in')->nullable();
            $table->date('check_out')->nullable();
            $table->unsignedTinyInteger('guests')->nullable();
            $table->string('status', 20)->default('new');         // new, replied, viewing, offered, closed, spam
            $table->text('notes')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        Schema::create('viewings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->dateTime('starts_at')->index();
            $table->unsignedSmallInteger('minutes')->default(20);
            $table->string('status', 20)->default('booked');      // booked, done, no_show, cancelled
            $table->string('notes', 255)->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // Certificates and checks with expiry dates (gas safety, EICR, EPC, licences, insurance...).
        Schema::create('compliance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->date('done_on')->nullable();
            $table->date('expires_on')->nullable()->index();
            $table->string('reference', 120)->nullable();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notes', 500)->nullable();
            $table->boolean('not_needed')->default(false);        // e.g. no gas supply
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->unique(['property_id', 'type']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('documentable');
            $table->string('title', 200);
            $table->string('category', 40)->default('other');
            $table->string('path', 255);                          // on the private disk, never served directly
            $table->string('original_name', 255);
            $table->string('mime', 120);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // To-dos: made by people, or by the system as reminders (auto_key stops duplicates).
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('details')->nullable();
            $table->date('due_on')->nullable()->index();
            $table->nullableMorphs('taskable');
            $table->string('auto_key', 120)->nullable()->unique();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // Optional card payments through Stripe Checkout.
        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenancy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 200);
            $table->unsignedInteger('amount');
            $table->string('payer_name', 120)->nullable();
            $table->string('payer_email', 190)->nullable();
            $table->string('status', 20)->default('open');        // open, paid, cancelled
            $table->string('stripe_session_id', 255)->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // A plain record of who did what, for the dashboard and for peace of mind.
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->string('action', 40);
            $table->string('description', 255);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['activities', 'payment_requests', 'tasks', 'documents', 'compliance_items', 'viewings',
            'enquiries', 'messages', 'expenses', 'issue_updates', 'issues'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
