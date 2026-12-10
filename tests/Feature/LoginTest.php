<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.demo_accounts' => false]);
    }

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

    public function test_login_page_shows_the_form_or_the_demo_accounts(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="password"', false)->assertDontSee(route('demo.login', 'student'));

        config(['app.demo_accounts' => true]);
        $this->get('/login')->assertOk()->assertSee(route('demo.login', 'student'))->assertSee(route('demo.login', 'teacher'));
    }
}
