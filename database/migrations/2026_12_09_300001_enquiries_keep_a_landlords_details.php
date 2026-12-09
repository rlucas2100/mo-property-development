<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Landlords can now ask for their home to be let or managed, from the Landlords
| page. Their answers (the help they'd like and a few words about the home) are
| kept with the enquiry.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->json('details')->nullable()->after('guests');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn('details');
        });
    }
};
