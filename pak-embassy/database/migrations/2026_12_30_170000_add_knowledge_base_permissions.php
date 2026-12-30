<?php

use App\Models\Module;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** CR-008: the Knowledge Base was open to every staff member because it had no permissions. */
return new class extends Migration
{
    private const PERMISSIONS = ['manage_knowledge_base', 'view_knowledge_base', 'create_knowledge_base', 'edit_knowledge_base', 'delete_knowledge_base'];

    public function up(): void
    {
        // A new installation gets them from AssignPermissionSeeder instead
        if (Permission::exists()) {
            $module = Module::firstOrCreate(['name' => 'knowledge_base_module']);
            foreach (self::PERMISSIONS as $name) {
                $permission = Permission::where('name', $name)->first()
                    ?? Permission::forceCreate(['name' => $name, 'guard_name' => 'web', 'module_id' => $module->id]);
                Role::where('name', 'super_admin')->first()?->givePermissionTo($permission);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSIONS)->delete();
        Module::where('name', 'knowledge_base_module')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
