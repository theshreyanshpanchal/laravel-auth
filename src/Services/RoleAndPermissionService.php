<?php

namespace Laraverse\LaravelAuth\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Laraverse\LaravelAuth\Enums\UserRole;
use Laraverse\LaravelAuth\Models\Permission;
use Laraverse\LaravelAuth\Models\Role;

class RoleAndPermissionService
{
    public function assignUserRoleWithPermissions(Authenticatable $user, string|UserRole $roleName): bool
    {
        $roleNameValue = $roleName instanceof UserRole ? $roleName->value : $roleName;

        $role = Role::where('name', $roleNameValue)->first();

        if (! $role) {
            return false;
        }

        $allPermissions = $this->permissionsForRole($role);

        $user->assignRole($role);
        $user->givePermissionTo($allPermissions);

        return true;
    }

    public function syncRoleUsersPermissions(Role $role): bool
    {
        $allPermissions = $this->permissionsForRole($role);
        $userModel = config('laravel-auth.user_model');
        $users = $userModel::role($role->name)->get();

        foreach ($users as $user) {
            $user->syncPermissions($allPermissions);
        }

        return true;
    }

    protected function permissionsForRole(Role $role)
    {
        $permissions = $role->permissions;
        $roleDisplayName = $role->display_name ?? ucfirst($role->name);

        $roleSpecificRequiredPermissions = Permission::whereNotNull('must_be_required_for_roles')
            ->get()
            ->filter(function ($permission) use ($roleDisplayName, $role) {
                $requiredForRoles = $permission->must_be_required_for_roles ?? [];

                return in_array($roleDisplayName, $requiredForRoles) || in_array($role->name, $requiredForRoles);
            });

        return $permissions->merge($roleSpecificRequiredPermissions)->unique('id');
    }
}
