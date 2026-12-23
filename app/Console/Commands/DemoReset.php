<?php

namespace App\Console\Commands;

use Faker\Factory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

/**
 * Puts the public demo back to its starting data, like ERP demos do, so every visitor sees the same site.
 * A copy of the data is taken first and put back when the rebuild fails, so visitors never see a half-filled demo.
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

        try {
            $this->backupDatabase();
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The backup failed, so the data was left as it is: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->call('down', ['--retry' => 60, '--refresh' => 20]);

        try {
            if ($this->call('migrate:fresh', ['--seed' => true, '--force' => true]) !== self::SUCCESS) {
                throw new RuntimeException('migrate:fresh did not finish.');
            }

            $this->call('cache:clear');
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The reset failed: '.$exception->getMessage());

            return $this->recover();
        }

        File::delete($this->backupPath());
        $this->call('up');

        $this->info('Demo data reset.');

        return self::SUCCESS;
    }

    /** Put the old data back after a failed reset. The site stays down when that fails too. */
    private function recover(): int
    {
        try {
            $this->restoreDatabase();
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The restore failed too: '.$exception->getMessage());
            $this->error('The site stays down and needs attention. The last good data is in '.$this->backupPath());

            return self::FAILURE;
        }

        File::delete($this->backupPath());
        $this->call('up');
        $this->warn('The data from before the reset was put back.');

        return self::FAILURE;
    }

    /** Save the current data to a file. Throws when no complete copy could be made. */
    protected function backupDatabase(): void
    {
        $path = $this->backupPath();

        if (app()->isDownForMaintenance() && File::exists($path)) {
            $this->warn('An earlier reset did not recover, so its backup is kept instead of copying incomplete data.');

            return;
        }

        File::ensureDirectoryExists(dirname($path), 0700);

        try {
            $this->databaseProcess()->run([
                'mysqldump',
                ...$this->connectionOptions(),
                '--single-transaction',
                '--no-tablespaces',
                '--result-file='.$path,
                $this->connectionConfig()['database'],
            ])->throw();

            if (! File::exists($path) || File::size($path) === 0) {
                throw new RuntimeException('mysqldump did not write any data.');
            }
        } catch (Throwable $exception) {
            File::delete($path);

            throw $exception;
        }
    }

    /** Load the saved copy back into the database. */
    protected function restoreDatabase(): void
    {
        // A seeder that stopped inside a transaction still holds locks that would block the restore.
        DB::disconnect();

        $backup = fopen($this->backupPath(), 'r');

        try {
            $this->databaseProcess()->input($backup)->run([
                'mysql',
                ...$this->connectionOptions(),
                $this->connectionConfig()['database'],
            ])->throw();
        } finally {
            if (is_resource($backup)) {
                fclose($backup);
            }
        }
    }

    protected function backupPath(): string
    {
        return storage_path('app/demo-reset/backup.sql');
    }

    /** The password goes through the environment, because other users of the server can read command lines. */
    private function databaseProcess(): PendingProcess
    {
        return Process::timeout(300)->env(['MYSQL_PWD' => (string) ($this->connectionConfig()['password'] ?? '')]);
    }

    /**
     * @return list<string>
     */
    private function connectionOptions(): array
    {
        $config = $this->connectionConfig();

        $server = empty($config['unix_socket'])
            ? ['--host='.$config['host'], '--port='.$config['port']]
            : ['--socket='.$config['unix_socket']];

        return [...$server, '--user='.$config['username'], '--default-character-set='.($config['charset'] ?? 'utf8mb4')];
    }

    /**
     * @return array<string, mixed>
     */
    private function connectionConfig(): array
    {
        $config = DB::connection()->getConfig();

        if (! in_array($config['driver'], ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('The demo reset can only back up MySQL or MariaDB, not '.$config['driver'].'.');
        }

        return $config;
    }

    /** The seeders need Faker. Check it before the old data is dropped, or the site stays empty. */
    protected function canSeed(): bool
    {
        return class_exists(Factory::class);
    }
}
