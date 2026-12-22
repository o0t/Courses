<?php

namespace Tests\Feature;

use App\Http\Middleware\HideInDemo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The recorded activity log holds IP addresses and browsers, so the shared demo admin must not see it.
 */
class ActivityLogAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_recorded_log_is_hidden_in_the_public_demo(): void
    {
        config(['app.demo_accounts' => true]);
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        $this->get('/activity')->assertNotFound();
        $this->get('/activity/cleared')->assertNotFound();
        $this->get('/activity/export')->assertNotFound();
        $this->post('/activity/live-search')->assertNotFound();
        $this->delete('/activity/clear-activity')->assertNotFound();

        $this->get(route('admin.activity'))->assertOk();
    }

    public function test_every_route_of_the_recorded_log_is_covered(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->uri().'/', 'activity/'));

        $this->assertNotEmpty($routes);
        $routes->each(fn ($route) => $this->assertContains(HideInDemo::class, $route->gatherMiddleware(), $route->uri()));
    }

    public function test_an_admin_can_open_the_recorded_log_outside_the_demo(): void
    {
        config(['app.demo_accounts' => false]);

        $this->actingAs(User::factory()->create()->assignRole('admin'))->get('/activity')->assertOk();
    }

    public function test_students_cannot_open_the_recorded_log(): void
    {
        config(['app.demo_accounts' => false]);

        $this->actingAs(User::factory()->create()->assignRole('student'))->get('/activity')->assertForbidden();
    }
}
