<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The log viewer shows server paths and error details, so only a real admin may open it.
 */
class LogViewerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_the_log_viewer(): void
    {
        $this->get('/log-viewer')->assertForbidden();
        $this->getJson('/log-viewer/api/files')->assertForbidden();
    }

    public function test_students_cannot_open_the_log_viewer(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/log-viewer/api/files')->assertForbidden();
    }

    public function test_an_admin_can_open_the_log_viewer(): void
    {
        config(['app.demo_accounts' => false]);

        $this->actingAs($this->admin())->getJson('/log-viewer/api/files')->assertOk();
    }

    public function test_nobody_can_open_the_log_viewer_in_the_public_demo(): void
    {
        config(['app.demo_accounts' => true]);

        $this->actingAs($this->admin())->getJson('/log-viewer/api/files')->assertForbidden();
    }

    private function admin(): User
    {
        Role::findOrCreate('admin');

        return User::factory()->create()->assignRole('admin');
    }
}
