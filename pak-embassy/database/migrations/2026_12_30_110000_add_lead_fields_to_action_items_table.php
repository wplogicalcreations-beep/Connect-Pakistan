<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** CR-010: an action item can be marked as a potential business lead. Existing items stay regular. */
    public function up(): void
    {
        Schema::table('action_items', function (Blueprint $table) {
            $table->boolean('is_lead')->default(false)->after('comment');
            $table->text('lead_description')->nullable()->after('is_lead');
        });
    }

    public function down(): void
    {
        Schema::table('action_items', function (Blueprint $table) {
            $table->dropColumn(['is_lead', 'lead_description']);
        });
    }
};
