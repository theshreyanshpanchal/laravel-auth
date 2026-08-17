<?php

use Illuminate\Support\Facades\Hash;
use Laraverse\LaravelAuth\Models\User;
use Laraverse\LaravelAuth\Services\RoleAndPermissionService;
use Tests\SessionAuthTestCase;

uses(SessionAuthTestCase::class);

function adminUrl(string $path = ''): string
{
    $prefix = trim((string) config('laravel-auth.session.route_prefix', 'admin'), '/');

    return '/'.trim($prefix.($path !== '' ? '/'.$path : ''), '/');
}
