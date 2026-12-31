<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** CR-017: bookings by hours or days, approved by staff with their own permission. */
return new class extends Migration
{
    public function up(): void
    {
        // Only requests made before this change have a duration in months
        DB::statement("ALTER TABLE booking_requests MODIFY COLUMN duration ENUM('0-3','3-6','6-12','12+') NULL");

        Schema::table('booking_requests', function (Blueprint $table) {
            // Local time in Saudi Arabia, as chosen in the form
            $table->dateTime('starts_at')->nullable()->index()->after('duration');
            $table->dateTime('ends_at')->nullable()->after('starts_at');
            $table->string('duration_type', 10)->nullable()->after('ends_at'); // hours or days
            $table->decimal('duration_count', 8, 2)->nullable()->after('duration_type');
            $table->decimal('total_price', 14, 2)->nullable()->after('duration_count'); // At the prices of that moment
        });

        // A new installation gets the permission from AssignPermissionSeeder instead.
        // Viewing was enough to approve until now, so nobody loses anything.
        $view = Permission::where('name', 'view_co_workspace_request')->first();
        if ($view) {
            $approve = Permission::where('name', 'approve_co_workspace_request')->first()
                ?? Permission::forceCreate(['name' => 'approve_co_workspace_request', 'guard_name' => 'web', 'module_id' => $view->module_id]);
            $view->roles->each->givePermissionTo($approve);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'approve_co_workspace_request')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // duration stays nullable: newer requests have none
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropColumn(['starts_at', 'ends_at', 'duration_type', 'duration_count', 'total_price']);
        });
    }
};
