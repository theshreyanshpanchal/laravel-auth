<?php

namespace Laraverse\LaravelAuth\Database\Seeders;

use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laraverse\LaravelAuth\Models\Permission;
use Laraverse\LaravelAuth\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        try {
            DB::beginTransaction();

            $file = config('laravel-auth.rbac_json_path')
                ?: dirname(__DIR__, 2).'/resources/rbac/roles_and_permissions.json';

            if (file_exists($file)) {
                $content = json_decode(file_get_contents($file));
                $roles = $content->roles ?? [];

                foreach ($roles as $role) {
                    $dbRole = Role::updateOrCreate([
                        'name' => $role->name,
                        'guard_name' => 'web',
                    ], [
                        'display_name' => $role->display_name,
                        'description' => $role->description,
                    ]);

                    if ($dbRole->permissions->count() === 0) {
                        $rolePermissions = $role->permissions ?? [];

                        if (count($rolePermissions)) {
                            $dbPermissions = Permission::whereIn('name', $rolePermissions)->pluck('name')->toArray();

                            $roleDisplayName = $role->display_name ?? ucfirst($role->name);

                            $roleSpecificRequiredPermissions = Permission::whereNotNull('must_be_required_for_roles')
                                ->get()
                                ->filter(function ($permission) use ($roleDisplayName, $role) {
                                    $requiredForRoles = $permission->must_be_required_for_roles ?? [];

                                    return in_array($roleDisplayName, $requiredForRoles) || in_array($role->name, $requiredForRoles);
                                })
                                ->pluck('name')
                                ->toArray();

                            $dbPermissions = array_unique(array_merge($dbPermissions, $roleSpecificRequiredPermissions));

                            $dbRole->givePermissionTo($dbPermissions);
                        }
                    }
                }
            }

            DB::commit();
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
        }
    }
}
