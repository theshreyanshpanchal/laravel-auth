<?php

namespace Laraverse\LaravelAuth\Database\Seeders;

use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laraverse\LaravelAuth\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        try {
            DB::beginTransaction();

            $file = config('laravel-auth.rbac_json_path')
                ?: dirname(__DIR__, 2).'/resources/rbac/roles_and_permissions.json';

            if (file_exists($file)) {
                $content = json_decode(file_get_contents($file));
                $permissions = $content->permissions ?? [];

                foreach ($permissions as $permission) {
                    $canBeDisabled = $permission->can_disabled ?? 1;
                    $isModuleDefaultPermission = $permission->is_module_default_permission ?? 0;
                    $tags = $permission->tags ?? [];
                    $mustBeRequiredForRoles = $permission->must_be_required_for_roles ?? [];

                    Permission::updateOrCreate([
                        'name' => $permission->name,
                        'guard_name' => $permission->guard_name ?? 'web',
                    ], [
                        'display_name' => $permission->display_name,
                        'description' => $permission->description,
                        'can_disabled' => $canBeDisabled,
                        'module' => $permission->module ?? null,
                        'tags' => $tags,
                        'is_module_default_permission' => $isModuleDefaultPermission,
                        'must_be_required_for_roles' => $mustBeRequiredForRoles,
                    ]);
                }
            }

            DB::commit();
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
        }
    }
}
