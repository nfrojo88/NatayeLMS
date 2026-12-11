<?php

namespace Database\Seeders;

use App\Domains\Access\Models\Permission;
use App\Domains\Access\Models\Role;
use App\Domains\Access\PermissionRegistry;
use App\Domains\Access\SystemRoles;
use Illuminate\Database\Seeder;

/**
 * Syncs permissions and system roles from code. Safe to run repeatedly.
 */
class AccessSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionRegistry::PERMISSIONS as $module => $permissions) {
            foreach ($permissions as $code => $name) {
                Permission::updateOrCreate(['code' => $code], ['name' => $name, 'module' => $module]);
            }
        }

        Permission::whereNotIn('code', PermissionRegistry::codes())->delete();

        $permissionIds = Permission::pluck('id', 'code');

        foreach (SystemRoles::definitions() as $code => $definition) {
            $role = Role::whereNull('school_id')->where('code', $code)->first() ?? new Role(['code' => $code]);
            $role->fill([
                'name' => $definition['name'],
                'description' => $definition['description'],
                'is_system' => true,
            ])->save();

            $role->permissions()->sync($permissionIds->only($definition['permissions'])->values());
        }
    }
}
