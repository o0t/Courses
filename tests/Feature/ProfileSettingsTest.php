<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(User $user, array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Sara',
            'last_name' => 'Ahmed',
            'username' => $user->username,
            'email' => $user->email,
            'phone' => '',
            'about' => 'Learning web development.',
        ], $overrides);
    }

    public function test_the_profile_saves_without_a_phone_number(): void
    {
        $user = User::factory()->create(['phone' => null]);

        $this->actingAs($user)->from(route('account.settings'))
            ->put(route('account.settings.update'), $this->form($user, ['public_profile' => 'on']))
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Sara', $user->first_name);
        $this->assertNull($user->phone);
        $this->assertSame('on', $user->public_profile);
    }

    public function test_a_phone_with_spaces_and_dashes_is_cleaned(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.settings.update'), $this->form($user, ['phone' => '+966 50-123 4567']))
            ->assertSessionHasNoErrors();

        $this->assertSame('+966501234567', $user->fresh()->phone);
    }

    public function test_a_wrong_phone_shows_a_clear_error_and_keeps_the_typed_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('account.settings'))
            ->put(route('account.settings.update'), $this->form($user, ['phone' => 'call me', 'first_name' => 'Nora']))
            ->assertSessionHasErrors('phone')
            ->assertSessionHasInput('first_name', 'Nora');

        $this->assertSame('Enter a phone number of 9 to 15 digits, optionally starting with +.', session('toast.message'));
    }

    public function test_short_names_like_ali_are_allowed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.settings.update'), $this->form($user, ['first_name' => 'Al', 'last_name' => 'Li']))
            ->assertSessionHasNoErrors();
    }

    public function test_another_users_email_cannot_be_taken(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.settings.update'), $this->form($user, ['email' => $other->email]))
            ->assertSessionHasErrors('email');
    }

    public function test_demo_accounts_keep_their_email_and_username_in_demo_mode(): void
    {
        config(['app.demo_accounts' => true]);
        $student = User::factory()->create(['email' => 'student@student.com', 'username' => 'sara']);

        $this->actingAs($student)->get(route('account.settings'))->assertOk()->assertSee('readonly', false);

        $this->actingAs($student)->put(route('account.settings.update'), $this->form($student, ['email' => 'mine@example.com', 'username' => 'taken']))
            ->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame('student@student.com', $student->email);
        $this->assertSame('sara', $student->username);
        $this->assertSame('Sara', $student->first_name);
    }

    public function test_saving_in_arabic_updates_the_arabic_name_only(): void
    {
        $user = User::factory()->create(['first_name' => 'Sara']);
        $user->setTranslation('ar', 'first_name', 'سارة')->save();

        $this->actingAs($user)->withSession(['locale' => 'ar'])
            ->put(route('account.settings.update'), $this->form($user, ['first_name' => 'سارة محمد']))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Sara', $user->original('first_name'));
        $this->assertSame('سارة محمد', $user->translation('first_name', 'ar'));
    }
}
