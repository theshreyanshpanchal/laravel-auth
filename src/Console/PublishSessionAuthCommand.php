<?php

namespace Laraverse\LaravelAuth\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Laraverse\LaravelAuth\Support\AuthCodePublisher;

class PublishSessionAuthCommand extends Command
{
    protected $signature = 'publish:session-auth {--force : Overwrite existing published files}';

    protected $description = 'Publish auth and RBAC application code (controllers, services, routes, models, and more) into the host app.';

    public function handle(): int
    {
        $published = (new AuthCodePublisher($this->laravel['files'], (bool) $this->option('force')))->publish();

        $this->info('Auth and RBAC code published into the application.');
        $this->newLine();
        $this->line('Published (or skipped if already present without --force):');

        foreach ($published as $path) {
            $this->line('  '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
        }

        if ($published === []) {
            $this->comment('No new files were written. Re-run with --force to overwrite.');
        }

        $this->requireHostDependencies();

        $this->newLine();
        $this->info('Next steps:');
        $this->line('  1. Review routes/auth.php, app/Http/Controllers/Auth, app/Services, and app/Models');
        $this->line('  2. php artisan migrate');
        $this->line('  3. php artisan db:seed --class=Database\\Seeders\\LaravelAuthSeeder');
        $this->newLine();
        $this->comment('The app can run without this package after publishing.');
        $this->line('  composer remove laraverse/laravel-auth');

        return self::SUCCESS;
    }

    protected function requireHostDependencies(): void
    {
        $this->newLine();
        $this->info('Adding laravel/sanctum and spatie/laravel-permission to this app so they stay after the package is removed...');

        $result = Process::path(base_path())
            ->timeout(300)
            ->run('composer require laravel/sanctum:"^4.0|^5.0" spatie/laravel-permission:"^6.0|^7.0|^8.0" --no-interaction');

        if ($result->successful()) {
            $this->info('Host composer.json now requires Sanctum and Spatie Permission directly.');

            return;
        }

        $this->warn('Could not run composer require automatically. Add these yourself before removing the package:');
        $this->line('  composer require laravel/sanctum:"^4.0|^5.0" spatie/laravel-permission:"^6.0|^7.0|^8.0"');

        if ($result->errorOutput() !== '') {
            $this->line($result->errorOutput());
        }
    }
}

