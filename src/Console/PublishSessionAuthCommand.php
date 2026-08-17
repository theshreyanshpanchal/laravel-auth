<?php

namespace Laraverse\LaravelAuth\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Laraverse\LaravelAuth\Support\SessionAuthCodePublisher;
use Throwable;

class PublishSessionAuthCommand extends Command
{
    protected $signature = 'publish:session-auth
        {--force : Overwrite existing published files}
        {--migrate : Run migrations}
        {--seed : Run LaravelAuthSeeder and AdminUserSeeder}';

    protected $description = 'Publish session-based admin panel auth into the host app.';

    public function handle(): int
    {
        $this->info('Publishing session admin auth and RBAC code into the application...');

        $published = (new SessionAuthCodePublisher($this->laravel['files'], (bool) $this->option('force')))->publish();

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
        $this->line('  1. Review routes/admin.php, resources/views/admin, and app/Http/Controllers/Admin');
        $this->line('  2. php artisan migrate');
        $this->line('  3. php artisan db:seed --class=Database\\Seeders\\LaravelAuthSeeder');
        $this->line('  4. php artisan db:seed --class=Database\\Seeders\\AdminUserSeeder');
        $this->newLine();
        $this->warn('Default admin credentials are for local development only.');
        $this->comment('Set LARAVERSE_ADMIN_EMAIL and a strong LARAVERSE_ADMIN_PASSWORD before production.');
        $this->comment('Keep LARAVERSE_ADMIN_FORCE_PASSWORD_CHANGE=true to require a password change on first login.');
        $this->line('  Visit /admin/login after seeding.');

        if ($this->option('migrate')) {
            $this->call('migrate');
        }

        if ($this->option('seed')) {
            try {
                $this->call('db:seed', [
                    '--class' => 'Database\\Seeders\\LaravelAuthSeeder',
                ]);
                $this->call('db:seed', [
                    '--class' => 'Database\\Seeders\\AdminUserSeeder',
                ]);
            } catch (Throwable $e) {
                $this->warn('Could not run seeders: '.$e->getMessage());
                $this->line('php artisan db:seed --class=Database\\Seeders\\LaravelAuthSeeder');
                $this->line('php artisan db:seed --class=Database\\Seeders\\AdminUserSeeder');
            }
        }

        $this->comment('Optional: php artisan permission:assign admin');

        return self::SUCCESS;
    }

    protected function requireHostDependencies(): void
    {
        $this->newLine();
        $this->info('Adding spatie/laravel-permission to this app...');

        $result = Process::path(base_path())
            ->timeout(300)
            ->run('composer require spatie/laravel-permission:"^6.0|^7.0|^8.0" --no-interaction');

        if ($result->successful()) {
            $this->info('Host composer.json now requires Spatie Permission directly.');

            return;
        }

        $this->warn('Could not run composer require automatically. Add this yourself if needed:');
        $this->line('  composer require spatie/laravel-permission:"^6.0|^7.0|^8.0"');

        if ($result->errorOutput() !== '') {
            $this->line($result->errorOutput());
        }
    }
}
