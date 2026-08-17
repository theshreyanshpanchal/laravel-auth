<?php

namespace Laraverse\LaravelAuth\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Laraverse\LaravelAuth\Support\AuthCodePublisher;
use Laraverse\LaravelAuth\Support\AuthMigrationCleaner;
use Throwable;

class PublishSanctumAuthCommand extends Command
{
    protected $signature = 'publish:sanctum-auth
        {--force : Overwrite existing published files}
        {--migrate : Run migrations}
        {--seed : Run LaravelAuthSeeder}';

    protected $description = 'Publish Sanctum auth and RBAC source into the host app so it works after this package is removed.';

    public function handle(): int
    {
        $this->info('Publishing Sanctum auth and RBAC code into the application...');

        $published = (new AuthCodePublisher($this->laravel['files'], (bool) $this->option('force')))->publish();

        $this->newLine();
        $this->line('Published (or skipped if already present without --force):');

        foreach ($published as $path) {
            $this->line('  '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
        }

        if ($published === []) {
            $this->comment('No new files were written. Re-run with --force to overwrite.');
        }

        $this->cleanupPersonalAccessTokenMigrations();
        $this->requireHostDependencies();

        $this->newLine();
        $this->info('Next steps:');
        $this->line('  1. Review routes/auth.php, app/Http/Controllers/Auth, app/Services, and app/Models');
        $this->line('  2. php artisan migrate');
        $this->line('  3. php artisan db:seed --class=Database\\Seeders\\LaravelAuthSeeder');
        $this->newLine();
        $this->comment('The app can run without this package after publishing.');
        $this->line('  composer remove laraverse/laravel-auth');

        if ($this->option('migrate')) {
            $this->call('migrate');
        }

        if ($this->option('seed')) {
            try {
                $this->call('db:seed', [
                    '--class' => 'Database\\Seeders\\LaravelAuthSeeder',
                ]);
            } catch (Throwable $e) {
                $this->warn('Could not run LaravelAuthSeeder: '.$e->getMessage());
                $this->line('php artisan db:seed --class=Database\\Seeders\\LaravelAuthSeeder');
            }
        }

        $this->comment('Optional: php artisan permission:assign admin');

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

    protected function cleanupPersonalAccessTokenMigrations(): void
    {
        $cleaner = new AuthMigrationCleaner($this->laravel['files']);
        $removed = $cleaner->removeDuplicatePersonalAccessTokenMigrations();

        if ($removed === []) {
            return;
        }

        $this->newLine();
        $this->warn('Removed duplicate personal_access_tokens migration(s) from database/migrations:');
        foreach ($removed as $file) {
            $this->line('  '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $file));
        }

        if ($cleaner->personalAccessTokensTableExists()) {
            $this->comment('Table personal_access_tokens already exists. Sanctum loads its migration from vendor.');
        }
    }
}
