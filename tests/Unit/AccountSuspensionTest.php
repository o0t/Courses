<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AccountSuspensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_is_suspended_only_when_the_date_is_set(): void
    {
        $user = User::factory()->make(['suspended_at' => null]);
        $this->assertFalse($user->isSuspended());

        $user->suspended_at = now();
        $this->assertTrue($user->isSuspended());
    }

    private function runMiddleware(): Response
    {
        $request = Request::create('/account');
        $request->setLaravelSession(app('session.store'));

        return (new EnsureAccountIsActive)->handle($request, fn () => new Response('next'));
    }

    public function test_middleware_lets_active_users_through(): void
    {
        Auth::login(User::factory()->create());

        $this->assertSame('next', $this->runMiddleware()->getContent());
        $this->assertTrue(Auth::check());
    }

    public function test_middleware_lets_guests_through(): void
    {
        $this->assertSame('next', $this->runMiddleware()->getContent());
    }

    public function test_middleware_signs_out_suspended_users(): void
    {
        Auth::login(User::factory()->create(['suspended_at' => now()]));

        $response = $this->runMiddleware();

        $this->assertTrue($response->isRedirect(route('login')));
        $this->assertFalse(Auth::check());
    }
}
