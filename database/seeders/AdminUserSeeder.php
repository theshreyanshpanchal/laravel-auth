<?php

namespace Laraverse\LaravelAuth\Database\Seeders;

use Illuminate\Database\Seeder;
use Laraverse\LaravelAuth\Models\User;
use Laraverse\LaravelAuth\Services\RoleAndPermissionService;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('laravel-auth.admin.email', 'admin@example.com');

        $attributes = [
            'name' => (string) config('laravel-auth.admin.name', 'Admin User'),
            'password' => (string) config('laravel-auth.admin.password', 'password'),
            'email_verified_at' => now(),
        ];

        if (config('laravel-auth.admin.force_password_change', true)) {
            $attributes['must_change_password'] = true;
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            $attributes
        );

        app(RoleAndPermissionService::class)->assignUserRoleWithPermissions(
            $user,
            (string) config('laravel-auth.admin.role', 'admin')
        );
    }
}
