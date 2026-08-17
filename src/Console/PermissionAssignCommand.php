<?php

namespace Laraverse\LaravelAuth\Console;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Laraverse\LaravelAuth\Enums\UserRole;
use Laraverse\LaravelAuth\Models\Permission;
use Laraverse\LaravelAuth\Models\Role;

class PermissionAssignCommand extends Command
{
    protected $signature = 'permission:assign {role=admin}';

    protected $description = 'Assign JSON-defined permissions to a role and its users';

    protected string $module = 'Console:Permissions:Assignment';

    public function handle(): void
    {
        try {
            $roleName = $this->argument('role') ?? 'admin';

            if (! in_array($roleName, UserRole::values(), true)) {
                $this->error('Invalid role name.');

                return;
            }

            $file = config('laravel-auth.rbac_json_path')
                ?: dirname(__DIR__, 2).'/resources/rbac/roles_and_permissions.json';

            if (! file_exists($file)) {
                $this->error('RBAC JSON file not found.');

                return;
            }

            $content = json_decode(file_get_contents($file));
            $roles = $content->roles ?? [];
            $roleDefinition = collect($roles)->where('name', $roleName)->first();

            if (! $roleDefinition) {
                $this->error('Role not found in RBAC JSON.');

                return;
            }

            $userPermissions = collect($roleDefinition->permissions ?? []);
            $userModel = config('laravel-auth.user_model');
            $users = $userModel::role($roleName)->get();
            $userRole = Role::where('name', $roleName)->first();
            $permissions = Permission::whereIn('name', $userPermissions)->pluck('name')->toArray();

            if ($userRole) {
                $roleDisplayName = $roleDefinition->display_name ?? ucfirst($roleName);

                $roleSpecificRequiredPermissions = Permission::whereNotNull('must_be_required_for_roles')
                    ->get()
                    ->filter(function ($permission) use ($roleDisplayName, $roleName) {
                        $requiredForRoles = $permission->must_be_required_for_roles ?? [];

                        if (! is_array($requiredForRoles)) {
                            $requiredForRoles = json_decode($requiredForRoles, true) ?? [];
                        }

                        return in_array($roleDisplayName, $requiredForRoles) || in_array($roleName, $requiredForRoles);
                    })
                    ->pluck('name')
                    ->toArray();

                $permissions = array_unique(array_merge($permissions, $roleSpecificRequiredPermissions));

                if (count($roleSpecificRequiredPermissions) > 0) {
                    $this->info('Including '.count($roleSpecificRequiredPermissions).' role-specific required permissions.');
                }

                $userRole->givePermissionTo($permissions);
            }

            if ($users->isNotEmpty()) {
                $users->each->givePermissionTo($permissions);
            }

            $formattedRoleName = ucfirst(strtolower($roleName));

            Log::info("$formattedRoleName permissions updated successfully");
            $this->info("$formattedRoleName permissions updated successfully");
        } catch (Exception $e) {
            Log::error('Module : '.$this->module.' Error msg - '.$e->getMessage());
            $this->error('Module : '.$this->module.' Error msg - '.$e->getMessage());
        }
    }
}
