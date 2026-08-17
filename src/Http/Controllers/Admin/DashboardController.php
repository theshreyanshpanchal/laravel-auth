<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers\Admin;

use Illuminate\View\View;

class DashboardController
{
    public function index(): View
    {
        return view('laravel-auth::admin.dashboard.index');
    }
}
