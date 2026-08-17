<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChangeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            if (! $request->routeIs('admin.password.*') && ! $request->routeIs('admin.logout')) {
                return redirect()
                    ->route('admin.password.edit')
                    ->with('status', 'Please change your default password before continuing.');
            }
        }

        return $next($request);
    }
}
