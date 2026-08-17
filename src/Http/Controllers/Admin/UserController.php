<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers\Admin;

use Illuminate\View\View;
use Laraverse\LaravelAuth\Models\User;

class UserController
{
    public function index(): View
    {
        $users = User::query()
            ->withTrashed()
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('laravel-auth::admin.users.index', compact('users'));
    }
}
