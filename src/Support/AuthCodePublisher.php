<?php

namespace Laraverse\LaravelAuth\Support;

use Illuminate\Filesystem\Filesystem;

class AuthCodePublisher
{
    public function __construct(
        protected Filesystem $files,
        protected bool $force = false,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function publish(): array
    {
        $published = [];

        foreach ($this->phpCopies() as $from => $to) {
            $published = array_merge($published, $this->copyPhpDirectory($from, $to));
        }

        $published[] = $this->writeTransformedFile(
            $this->packagePath('src/Console/PermissionAssignCommand.php'),
            app_path('Console/Commands/PermissionAssignCommand.php')
        );

        $published[] = $this->writeTransformedFile(
            $this->packagePath('src/Models/User.php'),
            app_path('Models/User.php')
        );

        $published[] = $this->writeTransformedFile(
            $this->packagePath('routes/sanctum.php'),
            base_path('routes/auth.php')
        );

        $published[] = $this->copyFile(
            $this->packagePath('resources/rbac/roles_and_permissions.json'),
            app_path('Docs/roles_and_permissions.json')
        );

        $published[] = $this->copyFile(
            $this->packagePath('resources/postman/Laravel-Auth.postman_collection.json'),
            base_path('postman/Laravel-Auth.postman_collection.json')
        );

        $published[] = $this->writeFile(
            config_path('laravel-auth.php'),
            $this->applicationConfig()
        );

        $published[] = $this->writeFile(
            app_path('Providers/AuthApiServiceProvider.php'),
            $this->authApiServiceProvider()
        );

        foreach ($this->files->files($this->packagePath('database/migrations')) as $file) {
            $published[] = $this->copyFile(
                $file->getPathname(),
                database_path('migrations/'.$file->getFilename())
            );
        }

        foreach ($this->files->files($this->packagePath('database/seeders')) as $file) {
            $published[] = $this->writeTransformedFile(
                $file->getPathname(),
                database_path('seeders/'.$file->getFilename())
            );
        }

        $published[] = $this->writeTransformedFile(
            $this->packagePath('database/factories/UserFactory.php'),
            database_path('factories/UserFactory.php')
        );

        $published = array_merge($published, $this->publishSanctumTests());

        $this->registerApplicationProvider();
        $this->pointAuthUserModel();

        return array_values(array_filter($published));
    }

    /**
     * @return array<string, string>
     */
    protected function phpCopies(): array
    {
        $src = $this->packagePath('src');

        return [
            $src.'/Http/Controllers' => app_path('Http/Controllers/Auth'),
            $src.'/Http/Requests' => app_path('Http/Requests'),
            $src.'/Http/Resources' => app_path('Http/Resources'),
            $src.'/Http/Middleware' => app_path('Http/Middleware'),
            $src.'/Http/Traits' => app_path('Traits'),
            $src.'/Services' => app_path('Services'),
            $src.'/Enums' => app_path('Enums'),
            $src.'/Notifications' => app_path('Notifications'),
            $src.'/Concerns' => app_path('Concerns'),
            $src.'/Exceptions' => app_path('Exceptions'),
            $src.'/Models' => app_path('Models'),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function copyPhpDirectory(string $from, string $to): array
    {
        $published = [];

        if (! $this->files->isDirectory($from)) {
            return $published;
        }

        foreach ($this->files->files($from) as $file) {
            if ($file->getFilename() === 'User.php' && str_contains($from, 'Models')) {
                continue;
            }

            $published[] = $this->writeTransformedFile(
                $file->getPathname(),
                $to.DIRECTORY_SEPARATOR.$file->getFilename()
            );
        }

        return $published;
    }

    protected function writeTransformedFile(string $from, string $to): ?string
    {
        if (! $this->files->exists($from)) {
            return null;
        }

        return $this->writeFile($to, $this->transform($this->files->get($from)));
    }

    protected function copyFile(string $from, string $to): ?string
    {
        if (! $this->files->exists($from)) {
            return null;
        }

        return $this->writeFile($to, $this->files->get($from));
    }

    protected function writeFile(string $to, string $contents): ?string
    {
        if ($this->files->exists($to) && ! $this->force) {
            return null;
        }

        $this->files->ensureDirectoryExists(dirname($to));
        $this->files->put($to, $contents);

        return $to;
    }

    protected function transform(string $contents): string
    {
        $replacements = [
            'namespace Laraverse\\LaravelAuth\\Http\\Controllers\\Admin;' => 'namespace App\\Http\\Controllers\\Admin;',
            'Laraverse\\LaravelAuth\\Http\\Controllers\\Admin\\' => 'App\\Http\\Controllers\\Admin\\',
            'namespace Laraverse\\LaravelAuth\\Http\\Controllers;' => 'namespace App\\Http\\Controllers\\Auth;',
            'Laraverse\\LaravelAuth\\Http\\Controllers\\' => 'App\\Http\\Controllers\\Auth\\',
            'namespace Laraverse\\LaravelAuth\\Http\\Traits;' => 'namespace App\\Traits;',
            'Laraverse\\LaravelAuth\\Http\\Traits' => 'App\\Traits',
            'namespace Laraverse\\LaravelAuth\\Http\\Requests;' => 'namespace App\\Http\\Requests;',
            'Laraverse\\LaravelAuth\\Http\\Requests\\' => 'App\\Http\\Requests\\',
            'namespace Laraverse\\LaravelAuth\\Http\\Resources;' => 'namespace App\\Http\\Resources;',
            'Laraverse\\LaravelAuth\\Http\\Resources\\' => 'App\\Http\\Resources\\',
            'namespace Laraverse\\LaravelAuth\\Http\\Middleware;' => 'namespace App\\Http\\Middleware;',
            'Laraverse\\LaravelAuth\\Http\\Middleware\\' => 'App\\Http\\Middleware\\',
            'namespace Laraverse\\LaravelAuth\\Console;' => 'namespace App\\Console\\Commands;',
            'namespace Laraverse\\LaravelAuth\\Database\\Seeders;' => 'namespace Database\\Seeders;',
            'Laraverse\\LaravelAuth\\Database\\Seeders\\' => 'Database\\Seeders\\',
            'namespace Laraverse\\LaravelAuth\\Database\\Factories;' => 'namespace Database\\Factories;',
            'Laraverse\\LaravelAuth\\Database\\Factories\\' => 'Database\\Factories\\',
            'namespace Laraverse\\LaravelAuth\\Concerns;' => 'namespace App\\Concerns;',
            'Laraverse\\LaravelAuth\\Concerns' => 'App\\Concerns',
            'namespace Laraverse\\LaravelAuth\\Services;' => 'namespace App\\Services;',
            'Laraverse\\LaravelAuth\\Services\\' => 'App\\Services\\',
            'namespace Laraverse\\LaravelAuth\\Notifications;' => 'namespace App\\Notifications;',
            'Laraverse\\LaravelAuth\\Notifications\\' => 'App\\Notifications\\',
            'namespace Laraverse\\LaravelAuth\\Enums;' => 'namespace App\\Enums;',
            'Laraverse\\LaravelAuth\\Enums\\' => 'App\\Enums\\',
            'namespace Laraverse\\LaravelAuth\\Models;' => 'namespace App\\Models;',
            'Laraverse\\LaravelAuth\\Models\\' => 'App\\Models\\',
            'namespace Laraverse\\LaravelAuth\\Exceptions;' => 'namespace App\\Exceptions;',
            'Laraverse\\LaravelAuth\\Exceptions\\' => 'App\\Exceptions\\',
            'namespace Laraverse\\LaravelAuth\\Tests;' => 'namespace Tests;',
            'Laraverse\\LaravelAuth\\Tests\\' => 'Tests\\',
            'Laraverse\\LaravelAuth\\' => 'App\\',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $contents);
    }

    protected function applicationConfig(): string
    {
        return <<<'PHP'
<?php

return [

    'user_model' => env('LARAVERSE_AUTH_USER_MODEL', \App\Models\User::class),

    'guard' => env('LARAVERSE_AUTH_GUARD', 'sanctum'),

    'route_prefix' => env('LARAVERSE_AUTH_PREFIX', 'api/v1/auth'),

    'route_middleware' => ['api'],

    'token_name' => env('LARAVERSE_AUTH_TOKEN_NAME', 'auth-token'),

    'token_expiration_minutes' => env('LARAVERSE_AUTH_TOKEN_EXPIRATION', 10080),

    'token_abilities' => ['*'],

    'default_role' => env('LARAVERSE_AUTH_DEFAULT_ROLE', 'user'),

    'rbac_json_path' => app_path('Docs/roles_and_permissions.json'),

    'load_package_routes' => false,

    'rate_limiting' => [
        'guest' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
    ],

    'permission_middleware' => [
        'profile.show' => 'view-profile',
        'profile.update' => 'update-profile',
    ],

];

PHP;
    }

    protected function authApiServiceProvider(): string
    {
        return <<<'PHP'
<?php

namespace App\Providers;

use App\Console\Commands\PermissionAssignCommand;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AuthApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('laravel-auth-guest', function (Request $request) {
            $maxAttempts = (int) config('laravel-auth.rate_limiting.guest.max_attempts', 10);
            $decayMinutes = (int) config('laravel-auth.rate_limiting.guest.decay_minutes', 1);

            return Limit::perMinutes($decayMinutes, $maxAttempts)->by($request->ip());
        });

        config([
            'permission.models.permission' => Permission::class,
            'permission.models.role' => Role::class,
            'sanctum.guard' => [],
        ]);

        $tokenExpiration = config('laravel-auth.token_expiration_minutes');

        if ($tokenExpiration !== null) {
            config(['sanctum.expiration' => (int) $tokenExpiration]);
        }

        if ($this->app->bound(\Spatie\Permission\PermissionRegistrar::class)) {
            $this->app->make(\Spatie\Permission\PermissionRegistrar::class)
                ->setPermissionClass(Permission::class)
                ->setRoleClass(Role::class);
        }

        $router = $this->app['router'];
        $router->aliasMiddleware('role', RoleMiddleware::class);
        $router->aliasMiddleware('permission', PermissionMiddleware::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                PermissionAssignCommand::class,
            ]);
        }

        Route::middleware(config('laravel-auth.route_middleware', ['api']))
            ->prefix(config('laravel-auth.route_prefix', 'api/v1/auth'))
            ->group(base_path('routes/auth.php'));
    }
}

PHP;
    }

    /**
     * @return array<int, string>
     */
    protected function publishSanctumTests(): array
    {
        $published = [];

        $published[] = $this->writeTransformedFile(
            $this->packagePath('tests/AuthTestCase.php'),
            base_path('tests/AuthTestCase.php')
        );

        $published[] = $this->writeTransformedFile(
            $this->packagePath('tests/Feature/AuthApiTest.php'),
            base_path('tests/Feature/Auth/AuthApiTest.php')
        );

        $published[] = $this->writeTransformedFile(
            $this->packagePath('tests/Pest.host.php'),
            base_path('tests/Feature/Auth/Pest.php')
        );

        return array_filter($published);
    }

    /**
     * @return array<int, string>
     */
    protected function publishTests(): array
    {
        return $this->publishSanctumTests();
    }

    protected function registerApplicationProvider(): void
    {
        $path = base_path('bootstrap/providers.php');

        if (! $this->files->exists($path)) {
            return;
        }

        $contents = $this->files->get($path);

        if (str_contains($contents, 'AuthApiServiceProvider::class')) {
            return;
        }

        $needle = 'App\\Providers\\AppServiceProvider::class,';
        $replacement = "App\\Providers\\AppServiceProvider::class,\n        App\\Providers\\AuthApiServiceProvider::class,";

        if (str_contains($contents, $needle)) {
            $this->files->put($path, str_replace($needle, $replacement, $contents));

            return;
        }

        $this->files->put(
            $path,
            str_replace(
                'return [',
                "return [\n        App\\Providers\\AuthApiServiceProvider::class,",
                $contents
            )
        );
    }

    protected function pointAuthUserModel(): void
    {
        $path = config_path('auth.php');

        if (! $this->files->exists($path)) {
            return;
        }

        $contents = $this->files->get($path);

        $updated = preg_replace(
            "/'model'\s*=>\s*env\(\s*'AUTH_MODEL'\s*,\s*[^)]+\)/",
            "'model' => env('AUTH_MODEL', App\\Models\\User::class)",
            $contents,
            1
        );

        if (is_string($updated) && $updated !== $contents) {
            $this->files->put($path, $updated);
        }
    }

    protected function packagePath(string $path = ''): string
    {
        return dirname(__DIR__, 2).($path !== '' ? DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path) : '');
    }
}
