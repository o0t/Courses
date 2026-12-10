<?php

namespace Tests\Unit;

use App\Models\User;
use Database\Seeders\RoleSeedr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The permission matrix from the platform structure.
 */
class RoleMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeedr::class);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function matrix(): array
    {
        return [
            'student comments' => ['student', 'create-comments', true],
            'student cannot answer as staff' => ['student', 'answer-questions', false],
            'student cannot edit content' => ['student', 'control-content', false],
            'assistant answers questions' => ['assistant', 'answer-questions', true],
            'assistant reviews projects' => ['assistant', 'review-projects', true],
            'assistant cannot edit curriculum' => ['assistant', 'control-content', false],
            'assistant cannot see earnings' => ['assistant', 'view-own-earnings', false],
            'teacher edits content' => ['teacher', 'control-content', true],
            'teacher sees own earnings' => ['teacher', 'view-own-earnings', true],
            'teacher cannot approve courses' => ['teacher', 'approve-courses', false],
            'teacher cannot manage finance' => ['teacher', 'manage-finance', false],
            'admin approves courses' => ['admin', 'approve-courses', true],
            'admin manages finance' => ['admin', 'manage-finance', true],
            'admin manages users' => ['admin', 'control-users', true],
            'member has nothing' => ['member', 'create-comments', false],
        ];
    }

    #[DataProvider('matrix')]
    public function test_role_has_expected_permission(string $role, string $permission, bool $expected): void
    {
        $user = User::factory()->create()->assignRole($role);

        $this->assertSame($expected, $user->hasPermissionTo($permission));
    }

    public function test_admin_has_every_permission(): void
    {
        $admin = Role::findByName('admin');

        $this->assertSame(
            Permission::count(),
            $admin->permissions()->count(),
        );
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(RoleSeedr::class);

        $this->assertSame(5, Role::count());
    }
}
