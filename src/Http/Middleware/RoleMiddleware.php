<?php

namespace Laraverse\LaravelAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laraverse\LaravelAuth\Http\Traits\ApiResponse;

class RoleMiddleware
{
    use ApiResponse;

    public function handle(
        Request $request,
        Closure $next,
        string|array $role,
        string|null $guard = null
    ) {
        $user = $request->user($guard) ?? $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return $this->errorResponse(401, 'Unauthenticated.');
            }

            abort(401, 'Unauthenticated.');
        }

        $roles = is_array($role) ? $role : explode('|', $role);

        if ($user->hasAnyRole($roles)) {
            return $next($request);
        }

        if ($request->expectsJson() === false && ! $request->is('api/*')) {
            abort(403, "You don't have the required role to access this resource.");
        }

        return $this->errorResponse(403, "You don't have the required role to access this resource.");
    }
}
