<?php

namespace Tests\Feature;

use App\Console\Commands\DemoReset;
use App\Models\User;
use App\Support\DemoSchedule;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    private ?string $temporaryStorage = null;

    private int $rebuilds = 0;

    private ?string $restoredData = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('avatars');
    }

    protected function tearDown(): void
    {
        config(['database.default' => 'sqlite']);

        if ($this->temporaryStorage) {
            File::deleteDirectory($this->temporaryStorage);
        }

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(User $user, UploadedFile $avatar): array
    {
        return [
            'first_name' => 'Sara',
            'last_name' => 'Ahmed',
            'phone' => '0501234567',
            'username' => $user->username,
            'email' => $user->email,
            'avatar' => $avatar,
        ];
    }

    public function test_the_demo_turns_back_every_upload(): void
    {
        config(['app.demo_accounts' => true]);
        $user = User::factory()->create(['avatar' => 'user.png']);

        $this->actingAs($user)->from(route('account.settings'))
            ->put(route('account.settings.update'), $this->profile($user, UploadedFile::fake()->image('me.png')))
            ->assertRedirect(route('account.settings'));

        $this->assertSame('user.png', $user->fresh()->avatar);
        $this->assertSame([], Storage::disk('avatars')->allFiles());

        $this->actingAs($user)
            ->putJson(route('account.settings.update'), $this->profile($user, UploadedFile::fake()->image('me.png')))
            ->assertForbidden()
            ->assertJson(['message' => 'Uploading files is turned off in the demo.']);
    }

    public function test_uploads_work_when_the_demo_is_off(): void
    {
        config(['app.demo_accounts' => false]);
        $user = User::factory()->create(['avatar' => 'user.png']);

        $this->actingAs($user)->put(route('account.settings.update'), $this->profile($user, UploadedFile::fake()->image('me.png')));

        $avatar = $user->fresh()->avatar;
        $this->assertNotSame('user.png', $avatar);
        Storage::disk('avatars')->assertExists($avatar);
    }

    public function test_an_avatar_that_is_not_an_image_is_never_saved(): void
    {
        config(['app.demo_accounts' => false]);
        $user = User::factory()->create(['avatar' => 'user.png']);

        $this->actingAs($user)->put(route('account.settings.update'), $this->profile($user, UploadedFile::fake()->create('shell.php', 1, 'text/x-php')))
            ->assertSessionHasErrors('avatar');

        $this->assertSame('user.png', $user->fresh()->avatar);
        $this->assertSame([], Storage::disk('avatars')->allFiles());
    }

    public function test_the_demo_banner_counts_down_to_the_next_reset(): void
    {
        config(['app.demo_accounts' => true, 'app.demo_reset_hours' => 6]);

        $this->get(route('index'))
            ->assertOk()
            ->assertSee('every 6 hours')
            ->assertSee('data-reset-at="'.DemoSchedule::nextResetAt()->getTimestampMs().'"', false);

        $this->get(route('login'))->assertSee('demo-banner', false);

        config(['app.demo_accounts' => false]);
        $this->get(route('index'))->assertDontSee('demo-banner', false);
    }

    public function test_resets_fall_on_fixed_hours(): void
    {
        config(['app.timezone' => 'UTC', 'app.demo_reset_hours' => 6]);
        $this->assertSame('2026-12-11 18:00', DemoSchedule::nextResetAt(CarbonImmutable::parse('2026-12-11 13:20', 'UTC'))->format('Y-m-d H:i'));

        config(['app.demo_reset_hours' => 24]);
        $this->assertSame('2026-12-12 00:00', DemoSchedule::nextResetAt(CarbonImmutable::parse('2026-12-11 13:20', 'UTC'))->format('Y-m-d H:i'));

        config(['app.demo_reset_hours' => 5]);
        $this->assertSame(6, DemoSchedule::hours());
    }

    public function test_the_reset_is_scheduled_and_refuses_outside_the_demo(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'demo:reset'));
        $this->assertNotNull($event);
        $this->assertSame(DemoSchedule::cron(), $event->expression);

        config(['app.demo_accounts' => false]);
        $this->artisan('demo:reset')->assertFailed();
    }

    public function test_the_reset_keeps_the_data_when_it_could_not_be_rebuilt(): void
    {
        config(['app.demo_accounts' => true]);
        $user = User::factory()->create();

        Artisan::registerCommand(new #[Signature('demo:reset {--force}')] class extends DemoReset
        {
            protected function canSeed(): bool
            {
                return false;
            }
        });

        $this->artisan('demo:reset')->expectsOutputToContain('Faker is not installed')->assertFailed();

        $this->assertModelExists($user);
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_everything_the_reset_needs_is_installed_in_production(): void
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);

        $this->assertArrayHasKey('fakerphp/faker', $composer['require']);
    }

    public function test_a_successful_reset_brings_the_site_up_and_removes_the_backup(): void
    {
        $this->prepareReset();
        $this->fakeDatabaseTools();

        $this->artisan('demo:reset')->expectsOutputToContain('Demo data reset.')->assertSuccessful();

        $this->assertSame(1, $this->rebuilds);
        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertFileDoesNotExist($this->backupPath());
        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'mysqldump'
            && $process->environment === ['MYSQL_PWD' => 'secret-password']
            && ! str_contains(implode(' ', $process->command), 'secret-password'));
        Process::assertDidntRun(fn (PendingProcess $process): bool => $process->command[0] === 'mysql');
    }

    public function test_a_failing_seeder_restores_the_data_and_brings_the_site_up(): void
    {
        $this->prepareReset(seederFails: true);
        $this->fakeDatabaseTools();

        $this->artisan('demo:reset')
            ->expectsOutputToContain('The reset failed: The seeder broke.')
            ->expectsOutputToContain('The data from before the reset was put back.')
            ->assertFailed();

        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'mysql'
            && $process->environment === ['MYSQL_PWD' => 'secret-password']
            && ! str_contains(implode(' ', $process->command), 'secret-password'));
        $this->assertSame('good data', $this->restoredData);
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_a_failed_backup_leaves_the_data_and_the_site_alone(): void
    {
        $this->prepareReset();
        $this->fakeDatabaseTools(backupWorks: false);

        $this->artisan('demo:reset')->expectsOutputToContain('The backup failed')->assertFailed();

        $this->assertSame(0, $this->rebuilds);
        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertFileDoesNotExist($this->backupPath());
    }

    public function test_the_site_stays_down_when_the_reset_and_the_restore_both_fail(): void
    {
        $this->prepareReset(seederFails: true);
        $this->fakeDatabaseTools(restoreWorks: false);
        $exceptions = Exceptions::fake();

        $this->artisan('demo:reset')
            ->expectsOutputToContain('The reset failed: The seeder broke.')
            ->expectsOutputToContain('The restore failed too')
            ->expectsOutputToContain('needs attention')
            ->assertFailed();

        $this->assertTrue(app()->isDownForMaintenance());
        $exceptions->assertReportedCount(2);
        $this->assertStringEqualsFile($this->backupPath(), 'good data');
    }

    public function test_a_reset_after_a_failed_restore_keeps_the_last_good_backup(): void
    {
        $this->prepareReset(seederFails: true);
        $this->fakeDatabaseTools();
        File::ensureDirectoryExists(dirname($this->backupPath()));
        File::put($this->backupPath(), 'older good data');
        $this->artisan('down')->assertSuccessful();

        $this->artisan('demo:reset')->expectsOutputToContain('its backup is kept')->assertFailed();

        $this->assertSame('older good data', $this->restoredData);
        Process::assertDidntRun(fn (PendingProcess $process): bool => $process->command[0] === 'mysqldump');
        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'mysql');
        $this->assertFalse(app()->isDownForMaintenance());
    }

    /** Use a MySQL config, a private storage folder and a stand-in for migrate:fresh, so nothing real is touched. */
    private function prepareReset(bool $seederFails = false): void
    {
        $this->temporaryStorage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'demo-reset-'.uniqid();
        File::ensureDirectoryExists($this->temporaryStorage.'/framework');
        app()->useStoragePath($this->temporaryStorage);

        config([
            'app.demo_accounts' => true,
            'logging.default' => 'null',
            'database.default' => 'mysql',
            'database.connections.mysql.password' => 'secret-password',
        ]);

        $rebuild = function () use ($seederFails): void {
            $this->rebuilds++;
            $this->assertTrue(app()->isDownForMaintenance());
            $this->assertFileExists($this->backupPath());

            if ($seederFails) {
                throw new RuntimeException('The seeder broke.');
            }
        };

        Artisan::registerCommand(new #[Signature('migrate:fresh {--seed} {--force}')] class($rebuild) extends Command
        {
            public function __construct(private Closure $rebuild)
            {
                parent::__construct();
            }

            public function handle(): int
            {
                ($this->rebuild)();

                return self::SUCCESS;
            }
        });
    }

    private function fakeDatabaseTools(bool $backupWorks = true, bool $restoreWorks = true): void
    {
        Process::preventStrayProcesses();
        Process::fake(function (PendingProcess $process) use ($backupWorks, $restoreWorks) {
            if ($process->command[0] === 'mysqldump') {
                File::put($this->backupPath(), $backupWorks ? 'good data' : 'half a fi');

                return Process::result(errorOutput: $backupWorks ? '' : 'Access denied', exitCode: $backupWorks ? 0 : 2);
            }

            $this->restoredData = stream_get_contents($process->input);

            return Process::result(errorOutput: $restoreWorks ? '' : 'Server has gone away', exitCode: $restoreWorks ? 0 : 1);
        });
    }

    private function backupPath(): string
    {
        return storage_path('app/demo-reset/backup.sql');
    }
}
