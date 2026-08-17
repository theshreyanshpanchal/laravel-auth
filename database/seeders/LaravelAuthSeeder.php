<?php

namespace Laraverse\LaravelAuth\Database\Seeders;

use Illuminate\Database\Seeder;

class LaravelAuthSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
        ]);
    }
}
