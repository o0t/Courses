<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function protectedPaths(): array
    {
        return [
            'home' => ['/home'],
            'teacher dashboard' => ['/teacher/courses/home'],
            'account settings' => ['/account/settings'],
            'report' => ['/report'],
            'activity log' => ['/activity'],
        ];
    }

    #[DataProvider('protectedPaths')]
    public function test_guests_are_sent_to_login(string $path): void
    {
        $this->get($path)->assertRedirect('/login');
    }

    public function test_debug_routes_are_removed(): void
    {
        $user = User::factory()->create();

        foreach (['/test', '/role', '/p'] as $path) {
            $this->actingAs($user)->get($path)->assertNotFound();
        }
    }

    public function test_student_cannot_open_teacher_pages(): void
    {
        $student = User::factory()->create();
        $student->assignRole(Role::findOrCreate('student', 'web'));

        $this->actingAs($student)->get('/teacher/courses/home')->assertForbidden();
    }

    public function test_only_admins_can_open_the_activity_log(): void
    {
        Role::findOrCreate('admin', 'web');
        $teacher = User::factory()->create();
        $teacher->assignRole(Role::findOrCreate('teacher', 'web'));

        $this->actingAs($teacher)->get('/activity')->assertForbidden();
    }

    public function test_language_switch_only_accepts_supported_locales(): void
    {
        $this->from('/')->get('/lan/ar')->assertRedirect('/')->assertSessionHas('locale', 'ar');
        $this->from('/')->get('/lan/fr')->assertRedirect('/')->assertSessionHas('locale', 'ar');
    }
}
