<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| A whole home can now also take short stays: rented by the month, or booked
| for a few nights like a holiday let while nobody rents it by the month.
| Only whole homes use it; a home let room by room or for short stays only
| ignores it.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->boolean('flexible')->default(false)->after('let_type');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('flexible');
        });
    }
};
