<?php

namespace App\Console\Commands;

use Faker\Factory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Puts the public demo back to its starting data, like ERP demos do, so every visitor sees the same site.
 */
#[Signature('demo:reset {--force : Reset even when demo mode is off}')]
#[Description('Rebuild the database with fresh demo data')]
class DemoReset extends Command
{
    public function handle(): int
    {
        if (! config('app.demo_accounts') && ! $this->option('force')) {
            $this->error('Demo mode is off, so the data was not reset. Pass --force to reset anyway.');

            return self::FAILURE;
        }

        if (! $this->canSeed()) {
            $this->error('Faker is not installed, so the data was left as it is. Run composer install and try again.');

            return self::FAILURE;
        }

        $this->call('down', ['--retry' => 60, '--refresh' => 20]);

        try {
            $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
            $this->call('cache:clear');
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The reset failed: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            $this->call('up');
        }

        $this->info('Demo data reset.');

        return self::SUCCESS;
    }

    /** The seeders need Faker. Check it before the old data is dropped, or the site stays empty. */
    protected function canSeed(): bool
    {
        return class_exists(Factory::class);
    }
}
