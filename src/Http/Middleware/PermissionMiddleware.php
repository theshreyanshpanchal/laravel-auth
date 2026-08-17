<?php

namespace Laraverse\LaravelAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laraverse\LaravelAuth\Http\Traits\ApiResponse;

class PermissionMiddleware
{
    use ApiResponse;

    public function handle(
        Request $request,
        Closure $next,
        string|array $permission,
        string|null $guard = null
    ) {
        $user = $request->user($guard) ?? $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return $this->errorResponse(401, 'Unauthenticated.');
            }

            abort(401, 'Unauthenticated.');
        }

        $permissions = is_array($permission) ? $permission : explode('|', $permission);

        if ($user->hasAnyUserPermission($permissions)) {
            return $next($request);
        }

        if ($request->expectsJson() === false && ! $request->is('api/*')) {
            abort(403, "You don't have permission to access this resource.");
        }

        return $this->errorResponse(403, "You don't have permission to access this resource.");
    }
}
