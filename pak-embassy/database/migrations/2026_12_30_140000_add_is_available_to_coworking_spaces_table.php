<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** CR-016: availability is separate from is_active, which is the Active / Pending publication status. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coworking_spaces', function (Blueprint $table) {
            $table->boolean('is_available')->default(true)->after('is_active');
        });

        // A new installation gets the permission from AssignPermissionSeeder instead
        $view = Permission::where('name', 'view_co_workspace')->first();
        if ($view) {
            $edit = Permission::where('name', 'edit_co_workspace')->first()
                ?? Permission::forceCreate(['name' => 'edit_co_workspace', 'guard_name' => 'web', 'module_id' => $view->module_id]);
            Role::where('name', 'super_admin')->first()?->givePermissionTo($edit);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'edit_co_workspace')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::table('coworking_spaces', function (Blueprint $table) {
            $table->dropColumn('is_available');
        });
    }
};
