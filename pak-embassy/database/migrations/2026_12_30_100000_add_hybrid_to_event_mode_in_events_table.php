<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** CR-009: events can also be hybrid. Existing onsite and virtual events are left untouched. */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->enum('event_mode', ['onsite', 'virtual', 'hybrid'])->nullable()->change();
        });
    }

    public function down(): void
    {
        // The old column cannot hold "hybrid", so those events fall back to onsite.
        DB::table('events')->where('event_mode', 'hybrid')->update(['event_mode' => 'onsite']);

        Schema::table('events', function (Blueprint $table) {
            $table->enum('event_mode', ['onsite', 'virtual'])->nullable()->change();
        });
    }
};
