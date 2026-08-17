<?php

namespace Laraverse\LaravelAuth\Tests;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Laraverse\LaravelAuth\Database\Seeders\AdminUserSeeder;

abstract class SessionTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminUserSeeder::class);

        Authenticate::redirectUsing(fn () => route('admin.login'));
        RedirectIfAuthenticated::redirectUsing(fn () => route('admin.dashboard'));
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('laravel-auth.load_session_routes', true);
        $app['config']->set('laravel-auth.admin.email', 'admin@example.com');
        $app['config']->set('laravel-auth.admin.password', 'password');
        $app['config']->set('laravel-auth.admin.force_password_change', false);

        $app['config']->set('auth.guards.web', [
            'driver' => 'session',
            'provider' => 'users',
        ]);

        $app['config']->set('auth.defaults.guard', 'web');

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('session.driver', 'array');
    }
}
