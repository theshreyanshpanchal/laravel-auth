<?php

use Laraverse\LaravelAuth\Tests\SessionTestCase;

uses(SessionTestCase::class)->in('Feature/AdminAuthTest.php');

function adminUrl(string $path = ''): string
{
    $prefix = trim((string) config('laravel-auth.session.route_prefix', 'admin'), '/');

    return '/'.trim($prefix.($path !== '' ? '/'.$path : ''), '/');
}
