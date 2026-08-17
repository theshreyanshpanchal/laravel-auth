<?php

namespace Laraverse\LaravelAuth\Support;

class SessionAuthCodePublisher extends AuthCodePublisher
{
    /**
     * @return array<int, string>
     */
    public function publish(): array
    {
        $published = [];

        $published = array_merge($published, $this->copyPhpDirectory(
            $this->packagePath('src/Http/Controllers/Admin'),
            app_path('Http/Controllers/Admin')
        ));

        foreach ([
            'AdminLoginRequest.php',
            'AdminChangePasswordRequest.php',
        ] as $request) {
            $published[] = $this->writeTransformedFile(
                $this->packagePath('src/Http/Requests/'.$request),
                app_path('Http/Requests/'.$request)
            );
        }

        foreach ([
            'SessionAuthService.php',
            'RoleAndPermissionService.php',
        ] as $service) {
            $published[] = $this->writeTransformedFile(
                $this->packagePath('src/Services/'.$service),
                app_path('Services/'.$service)
            );
        }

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
            $this->packagePath('routes/session.php'),
            base_path('routes/admin.php')
        );

        $published = array_merge($published, $this->publishViews());

        $published[] = $this->copyFile(
            $this->packagePath('resources/rbac/roles_and_permissions.json'),
            app_path('Docs/roles_and_permissions.json')
        );

        $published[] = $this->writeFile(
            config_path('laravel-auth.php'),
            $this->applicationConfig()
        );

        $published[] = $this->writeFile(
            app_path('Providers/AuthWebServiceProvider.php'),
            $this->authWebServiceProvider()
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

        $published = array_merge($published, $this->publishSessionTests());

        $this->registerWebApplicationProvider();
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
            $src.'/Http/Middleware' => app_path('Http/Middleware'),
            $src.'/Concerns' => app_path('Concerns'),
            $src.'/Enums' => app_path('Enums'),
            $src.'/Models' => app_path('Models'),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function publishViews(): array
    {
        $published = [];
        $from = $this->packagePath('resources/views/admin');

        if (! $this->files->isDirectory($from)) {
            return $published;
        }

        foreach ($this->files->allFiles($from) as $file) {
            $relative = str_replace($from.DIRECTORY_SEPARATOR, '', $file->getPathname());
            $published[] = $this->copyFile(
                $file->getPathname(),
                resource_path('views/admin'.DIRECTORY_SEPARATOR.$relative)
            );
        }

        return $published;
    }

    /**
     * @return array<int, string>
     */
    protected function publishSessionTests(): array
    {
        $published = [];

        $published[] = $this->writeTransformedFile(
            $this->packagePath('tests/SessionAuthTestCase.php'),
            base_path('tests/SessionAuthTestCase.php')
        );

        $published[] = $this->writeTransformedFile(
            $this->packagePath('tests/Feature/AdminAuthTest.php'),
            base_path('tests/Feature/Admin/AdminAuthTest.php')
        );

        $published[] = $this->writeTransformedFile(
            $this->packagePath('tests/Pest.session.host.php'),
            base_path('tests/Feature/Admin/Pest.php')
        );

        return array_filter($published);
    }

    protected function transform(string $contents): string
    {
        return str_replace(
            'laravel-auth::admin',
            'admin',
            parent::transform($contents)
        );
    }

    protected function applicationConfig(): string
    {
        return <<<'PHP'
<?php

return [

    'user_model' => env('LARAVERSE_AUTH_USER_MODEL', \App\Models\User::class),

    'guard' => env('LARAVERSE_AUTH_GUARD', 'web'),

    'route_prefix' => env('LARAVERSE_AUTH_PREFIX', 'api/v1/auth'),

    'route_middleware' => ['api'],

    'token_name' => env('LARAVERSE_AUTH_TOKEN_NAME', 'auth-token'),

    'token_expiration_minutes' => env('LARAVERSE_AUTH_TOKEN_EXPIRATION', 10080),

    'token_abilities' => ['*'],

    'default_role' => env('LARAVERSE_AUTH_DEFAULT_ROLE', 'user'),

    'rbac_json_path' => app_path('Docs/roles_and_permissions.json'),

    'load_package_routes' => false,

    'load_session_routes' => false,

    'session' => [
        'route_prefix' => env('LARAVERSE_ADMIN_PREFIX', 'admin'),
        'route_middleware' => ['web'],
        'guard' => 'web',
    ],

    'admin' => [
        'name' => env('LARAVERSE_ADMIN_NAME', 'Admin User'),
        'email' => env('LARAVERSE_ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('LARAVERSE_ADMIN_PASSWORD', 'password'),
        'role' => env('LARAVERSE_ADMIN_ROLE', 'admin'),
        'force_password_change' => env('LARAVERSE_ADMIN_FORCE_PASSWORD_CHANGE', true),
    ],

    'rate_limiting' => [
        'guest' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],
        'admin_login' => [
            'max_attempts' => 5,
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

    protected function authWebServiceProvider(): string
    {
        return <<<'PHP'
<?php

namespace App\Providers;

use App\Console\Commands\PermissionAssignCommand;
use App\Http\Middleware\ForcePasswordChangeMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AuthWebServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('laravel-auth-admin-login', function (Request $request) {
            $maxAttempts = (int) config('laravel-auth.rate_limiting.admin_login.max_attempts', 5);
            $decayMinutes = (int) config('laravel-auth.rate_limiting.admin_login.decay_minutes', 1);

            return Limit::perMinutes($decayMinutes, $maxAttempts)->by($request->ip());
        });

        config([
            'permission.models.permission' => Permission::class,
            'permission.models.role' => Role::class,
        ]);

        if ($this->app->bound(\Spatie\Permission\PermissionRegistrar::class)) {
            $this->app->make(\Spatie\Permission\PermissionRegistrar::class)
                ->setPermissionClass(Permission::class)
                ->setRoleClass(Role::class);
        }

        Authenticate::redirectUsing(fn () => route('admin.login'));
        RedirectIfAuthenticated::redirectUsing(fn () => route('admin.dashboard'));

        $router = $this->app['router'];
        $router->aliasMiddleware('role', RoleMiddleware::class);
        $router->aliasMiddleware('permission', PermissionMiddleware::class);
        $router->aliasMiddleware('admin.force-password-change', ForcePasswordChangeMiddleware::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                PermissionAssignCommand::class,
            ]);
        }

        Route::middleware(config('laravel-auth.session.route_middleware', ['web']))
            ->prefix(config('laravel-auth.session.route_prefix', 'admin'))
            ->name('admin.')
            ->group(base_path('routes/admin.php'));
    }
}

PHP;
    }

    protected function registerWebApplicationProvider(): void
    {
        $path = base_path('bootstrap/providers.php');

        if (! $this->files->exists($path)) {
            return;
        }

        $contents = $this->files->get($path);

        if (str_contains($contents, 'AuthWebServiceProvider::class')) {
            return;
        }

        $needle = 'App\\Providers\\AppServiceProvider::class,';
        $replacement = "App\\Providers\\AppServiceProvider::class,\n        App\\Providers\\AuthWebServiceProvider::class,";

        if (str_contains($contents, $needle)) {
            $this->files->put($path, str_replace($needle, $replacement, $contents));

            return;
        }

        $this->files->put(
            $path,
            str_replace(
                'return [',
                "return [\n        App\\Providers\\AuthWebServiceProvider::class,",
                $contents
            )
        );
    }
}
