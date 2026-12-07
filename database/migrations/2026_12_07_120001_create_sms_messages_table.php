<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Text message alerts to the people who run the business. Each row is one
| text: waiting (quiet hours, or combined with others later), sent, failed,
| combined into a summary text, or skipped (monthly limit). Rows older than
| six months are deleted automatically.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 30);                          // urgent_repair, enquiry, summary, code, test...
            $table->string('to', 20);                            // +447700900123
            $table->string('body', 400);
            $table->boolean('urgent')->default(false);
            $table->string('status', 12)->default('waiting');    // waiting, sending, sent, failed, combined, skipped
            $table->timestamp('send_after')->nullable();         // waiting until quiet hours end
            $table->unsignedTinyInteger('segments')->default(1);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('provider', 20)->nullable();
            $table->string('provider_id', 64)->nullable();
            $table->string('error', 255)->nullable();
            $table->unsignedBigInteger('combined_into')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'send_after']);
            $table->index(['user_id', 'created_at']);
            $table->index('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
    }
};
