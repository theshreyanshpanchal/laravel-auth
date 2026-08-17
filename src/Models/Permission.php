<?php

namespace Laraverse\LaravelAuth\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $fillable = [
        'name',
        'guard_name',
        'display_name',
        'description',
        'can_disabled',
        'module',
        'tags',
        'is_module_default_permission',
        'must_be_required_for_roles',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'must_be_required_for_roles' => 'array',
            'can_disabled' => 'boolean',
            'is_module_default_permission' => 'boolean',
        ];
    }
}
