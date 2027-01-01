<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The days on which a space can be booked. Spaces saved before this have no dates and stay open all the time. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coworking_spaces', function (Blueprint $table) {
            $table->date('available_from')->nullable()->after('is_available');
            $table->date('available_until')->nullable()->after('available_from');
        });
    }

    public function down(): void
    {
        Schema::table('coworking_spaces', function (Blueprint $table) {
            $table->dropColumn(['available_from', 'available_until']);
        });
    }
};
