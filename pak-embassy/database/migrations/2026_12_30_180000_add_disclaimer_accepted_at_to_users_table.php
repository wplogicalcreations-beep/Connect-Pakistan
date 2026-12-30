<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** CR-006 / CR-015: remember who accepted the disclaimer, so that accounts added by staff are asked too. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('disclaimer_accepted_at')->nullable()->after('is_active');
        });

        // An invitation could only be completed by accepting the disclaimer
        DB::table('invitations')->whereNotNull('completed_at')->orderBy('id')->each(
            fn ($invitation) => DB::table('users')->where('id', $invitation->user_id)->update(['disclaimer_accepted_at' => $invitation->completed_at])
        );
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('disclaimer_accepted_at'));
    }
};
