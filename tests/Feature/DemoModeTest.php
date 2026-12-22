<?php

namespace Tests\Feature;

use App\Console\Commands\DemoReset;
use App\Models\User;
use App\Support\DemoSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('avatars');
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
}
