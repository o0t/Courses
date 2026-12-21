<?php

namespace Tests\Feature;

use App\Models\Courses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestJoinTest extends TestCase
{
    use RefreshDatabase;

    /** The headers live.js sends with every form. */
    private const LIVE = ['X-Requested-With' => 'XMLHttpRequest', 'X-Live' => '1', 'Accept' => '*/*'];

    private string $coursePage;

    protected function setUp(): void
    {
        parent::setUp();

        Courses::factory()->create(['user_id' => User::factory()->create()->id, 'title' => 'HTML Basics', 'url' => 'html']);
        User::factory()->create(['email' => 'student@student.com'])->assignRole('student');
        $this->coursePage = route('course.view', 'html');
    }

    public function test_a_guest_who_joins_a_course_is_sent_to_sign_in(): void
    {
        $this->from($this->coursePage)->withHeaders(self::LIVE)
            ->post(route('course.subscribe', 'HTML Basics'))
            ->assertRedirect(route('login'));
    }

    public function test_the_demo_sign_in_brings_the_guest_back_to_the_course(): void
    {
        config(['app.demo_accounts' => true]);

        $this->from($this->coursePage)->withHeaders(self::LIVE)->post(route('course.subscribe', 'HTML Basics'));

        $this->get(route('login'))->assertSee('You will go back to the course.');
        $this->post(route('demo.login', 'student'))->assertRedirect($this->coursePage);
    }

    public function test_the_demo_sign_in_ignores_pages_of_other_roles(): void
    {
        config(['app.demo_accounts' => true]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->post(route('demo.login', 'student'))->assertRedirect(route('home'));
    }

    public function test_api_style_requests_still_get_a_json_error(): void
    {
        $this->postJson(route('course.subscribe', 'HTML Basics'))->assertUnauthorized()->assertJsonStructure(['message']);
    }

    public function test_only_guests_of_the_demo_are_invited_to_try_it(): void
    {
        config(['app.demo_accounts' => true]);
        $this->get('/')->assertSee('id="demo-welcome"', false)
            ->assertSee(url('lan/ar'))->assertSee('data-welcome-theme="dark"', false);
        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('id="demo-welcome"', false);

        auth()->logout();
        config(['app.demo_accounts' => false]);
        $this->get('/')->assertDontSee('id="demo-welcome"', false);
    }
}
