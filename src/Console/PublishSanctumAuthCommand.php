<?php

namespace Laraverse\LaravelAuth\Console;

use Illuminate\Console\Command;
use Laraverse\LaravelAuth\Database\Seeders\LaravelAuthSeeder;
use Throwable;

class PublishSanctumAuthCommand extends Command
{
    protected $signature = 'publish:sanctum-auth {--migrate : Run migrations} {--seed : Run LaravelAuthSeeder}';

    protected $description = 'Publish Sanctum auth config, migrations, RBAC JSON, and seeders.';

    public function handle(): int
    {
        $this->info('This package requires laravel/sanctum and spatie/laravel-permission to be installed in the host application.');
        $this->comment('Do not publish Sanctum migrations if personal_access_tokens already exists.');

        foreach ([
            'laravel-auth-config',
            'laravel-auth-migrations',
            'laravel-auth-rbac',
            'laravel-auth-seeders',
            'laravel-auth-postman',
        ] as $tag) {
            $this->call('vendor:publish', [
                '--tag' => $tag,
            ]);
        }

        $this->newLine();
        $this->info('Next steps:');
        $this->line('  1. Add to your User model: HasApiTokens, HasRoles, SoftDeletes, HasUserPermissions, MustVerifyEmail');
        $this->line('  2. php artisan migrate');
        $this->line('  3. php artisan db:seed --class=Laraverse\\LaravelAuth\\Database\\Seeders\\LaravelAuthSeeder');
        $this->line('     If you published seeders, you can use the Database\\Seeders copies instead.');

        if ($this->option('migrate')) {
            $this->call('migrate');
        }

        if ($this->option('seed')) {
            try {
                $this->call('db:seed', [
                    '--class' => LaravelAuthSeeder::class,
                ]);
            } catch (Throwable $e) {
                $this->warn('Could not run LaravelAuthSeeder: '.$e->getMessage());
                $this->line('php artisan db:seed --class=Laraverse\\LaravelAuth\\Database\\Seeders\\LaravelAuthSeeder');
            }
        }

        $this->comment('Optional: php artisan permission:assign admin');

        return self::SUCCESS;
    }
}
