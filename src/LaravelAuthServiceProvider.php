<?php

namespace Laraverse\LaravelAuth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Laraverse\LaravelAuth\Console\PermissionAssignCommand;
use Laraverse\LaravelAuth\Console\PublishSanctumAuthCommand;
use Laraverse\LaravelAuth\Console\PublishSessionAuthCommand;
use Laraverse\LaravelAuth\Http\Middleware\PermissionMiddleware;
use Laraverse\LaravelAuth\Http\Middleware\RoleMiddleware;
use Laraverse\LaravelAuth\Models\Permission;
use Laraverse\LaravelAuth\Models\Role;

class LaravelAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/laravel-auth.php', 'laravel-auth');
    }

    public function boot(): void
    {
        $this->app->booted(function () {
            if (! config('laravel-auth.load_package_routes', true)) {
                return;
            }

            config([
                'permission.models.permission' => Permission::class,
                'permission.models.role' => Role::class,
                'sanctum.guard' => [],
            ]);

            if ($this->app->bound(\Spatie\Permission\PermissionRegistrar::class)) {
                $this->app->make(\Spatie\Permission\PermissionRegistrar::class)
                    ->setPermissionClass(Permission::class)
                    ->setRoleClass(Role::class);
            }
        });

        $this->registerPublishing();
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->registerRateLimiters();
        $this->registerCommands();

        if (config('laravel-auth.load_package_routes', true)) {
            $this->registerMiddleware();
            $this->registerRoutes();
        }
    }

    protected function registerRateLimiters(): void
    {
        RateLimiter::for('laravel-auth-guest', function (Request $request) {
            $maxAttempts = (int) config('laravel-auth.rate_limiting.guest.max_attempts', 10);
            $decayMinutes = (int) config('laravel-auth.rate_limiting.guest.decay_minutes', 1);

            return Limit::perMinutes($decayMinutes, $maxAttempts)->by($request->ip());
        });
    }

    protected function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/laravel-auth.php' => config_path('laravel-auth.php'),
        ], 'laravel-auth-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'laravel-auth-migrations');

        $this->publishes([
            __DIR__.'/../resources/rbac/roles_and_permissions.json' => app_path('Docs/roles_and_permissions.json'),
        ], 'laravel-auth-rbac');

        $this->publishes([
            __DIR__.'/../database/seeders' => database_path('seeders'),
        ], 'laravel-auth-seeders');

        $this->publishes([
            __DIR__.'/../resources/postman/Laravel-Auth.postman_collection.json' => base_path('postman/Laravel-Auth.postman_collection.json'),
        ], 'laravel-auth-postman');
    }

    protected function registerMiddleware(): void
    {
        $router = $this->app['router'];

        $router->aliasMiddleware('role', RoleMiddleware::class);
        $router->aliasMiddleware('permission', PermissionMiddleware::class);
    }

    protected function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            PublishSanctumAuthCommand::class,
            PublishSessionAuthCommand::class,
            PermissionAssignCommand::class,
        ]);
    }

    protected function registerRoutes(): void
    {
        Route::middleware(config('laravel-auth.route_middleware', ['api']))
            ->prefix(config('laravel-auth.route_prefix', 'api/auth'))
            ->group(__DIR__.'/../routes/sanctum.php');
    }
}
