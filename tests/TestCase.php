<?php

namespace Laraverse\LaravelAuth\Tests;

use Laraverse\LaravelAuth\Database\Seeders\LaravelAuthSeeder;
use Laraverse\LaravelAuth\LaravelAuthServiceProvider;
use Laraverse\LaravelAuth\Models\Permission;
use Laraverse\LaravelAuth\Models\Role;
use Laravel\Sanctum\SanctumServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LaravelAuthSeeder::class);
    }

    protected function getPackageProviders($app): array
    {
        return [
            LaravelAuthServiceProvider::class,
            PermissionServiceProvider::class,
            SanctumServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('auth.guards.sanctum', [
            'driver' => 'sanctum',
            'provider' => 'users',
        ]);

        $app['config']->set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => \Laraverse\LaravelAuth\Models\User::class,
        ]);

        $app['config']->set('sanctum.guard', []);

        $app['config']->set('permission.models.permission', Permission::class);
        $app['config']->set('permission.models.role', Role::class);
        $app['config']->set('laravel-auth.user_model', \Laraverse\LaravelAuth\Models\User::class);
        $app['config']->set('laravel-auth.load_package_routes', true);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../vendor/laravel/sanctum/database/migrations');
    }
}
