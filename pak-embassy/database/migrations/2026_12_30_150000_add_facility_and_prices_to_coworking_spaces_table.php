<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** CR-018: several rooms and spaces in one facility, each with its own hourly and/or daily price. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coworking_spaces', function (Blueprint $table) {
            $table->string('facility_name')->nullable()->index()->after('name');
            // starting_price and month_rentals stay for spaces saved before this change
            $table->decimal('hourly_price', 10, 2)->nullable()->after('month_rentals');
            $table->decimal('daily_price', 10, 2)->nullable()->after('hourly_price');
            // Rooms of one facility share its contact details
            if (Schema::hasIndex('coworking_spaces', ['email'], 'unique')) {
                $table->dropUnique(['email']);
            }
        });

        // A new installation gets the permission from AssignPermissionSeeder instead
        $view = Permission::where('name', 'view_co_workspace')->first();
        if ($view) {
            $delete = Permission::where('name', 'delete_co_workspace')->first()
                ?? Permission::forceCreate(['name' => 'delete_co_workspace', 'guard_name' => 'web', 'module_id' => $view->module_id]);
            Role::where('name', 'super_admin')->first()?->givePermissionTo($delete);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'delete_co_workspace')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // The unique email is not restored: rooms may share one by now
        Schema::table('coworking_spaces', function (Blueprint $table) {
            $table->dropColumn(['facility_name', 'hourly_price', 'daily_price']);
        });
    }
};
