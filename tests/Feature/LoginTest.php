<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_with_email_from_the_login_form(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.com', 'username' => 'reader']);

        $this->post('/login', ['email_username' => 'reader@example.com', 'password' => 'password'])
            ->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_in_with_username(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.com', 'username' => 'reader']);

        $this->post('/login', ['email_username' => 'reader', 'password' => 'password'])
            ->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'reader@example.com']);

        $this->post('/login', ['email_username' => 'reader@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email_username');

        $this->assertGuest();
    }

    public function test_new_user_can_register(): void
    {
        Role::create(['name' => 'member']);

        $this->post('/register', [
            'first_name' => 'Rayan',
            'last_name' => 'Tester',
            'username' => 'newuser',
            'email' => 'new@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect('/home');

        $this->assertAuthenticated();
        $this->assertTrue(User::firstWhere('email', 'new@example.com')->hasRole('member'));
    }
}
