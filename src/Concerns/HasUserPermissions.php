<?php

namespace Laraverse\LaravelAuth\Concerns;

trait HasUserPermissions
{
    public function hasAnyUserPermission(string|array $permissions): bool
    {
        $permissions = is_array($permissions) ? $permissions : explode('|', $permissions);

        return $this->getDirectPermissions()->pluck('name')->intersect($permissions)->isNotEmpty();
    }
}
