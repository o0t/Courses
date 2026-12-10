<?php

namespace Tests\Feature;

use App\Models\AboutCourse;
use App\Models\Courses;
use App\Models\Report;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Spatie\Tags\Tag;
use Tests\TestCase;

class PlatformFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['member', 'student', 'teacher', 'admin'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    public function test_subscribing_makes_the_user_a_student_once(): void
    {
        $course = $this->course(['subscribers' => 0]);
        $member = User::factory()->create()->assignRole('member');

        $this->actingAs($member)->post(route('course.subscribe', $course->title))
            ->assertRedirect(route('course.content', $course->title));
        $this->actingAs($member)->post(route('course.subscribe', $course->title));

        $this->assertSame(1, Subscribers::where('user_id', $member->id)->count());
        $this->assertSame(1, $course->fresh()->subscribers);
        $this->assertTrue($member->fresh()->hasRole('student'));
    }

    public function test_subscribe_needs_post_and_login(): void
    {
        $course = $this->course();

        $this->post(route('course.subscribe', $course->title))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/course/'.$course->title.'/subscribe')->assertMethodNotAllowed();
        $this->assertSame(0, Subscribers::count());
    }

    public function test_paid_courses_cannot_be_joined_for_free(): void
    {
        $course = $this->course(['subscribers_status' => 'paid']);

        $this->actingAs(User::factory()->create())->post(route('course.subscribe', $course->title));

        $this->assertSame(0, Subscribers::count());
    }

    public function test_search_returns_title_link_and_tags(): void
    {
        $course = $this->course(['title' => 'Laravel Basics', 'url' => 'laravel-basics']);
        $course->attachTag('Web development');
        $this->course(['title' => 'Cooking']);

        $this->postJson(route('course.search'), ['search' => 'larav'])
            ->assertOk()
            ->assertExactJson([[
                'title' => 'Laravel Basics',
                'url' => route('course.view', 'laravel-basics'),
                'tags' => ['Web development'],
            ]]);
    }

    public function test_user_can_send_a_report_with_a_screenshot(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('report.store'), [
            'title' => 'Video does not play',
            'description' => 'The second lesson video stays black.',
            'attachment' => UploadedFile::fake()->image('shot.png'),
        ])->assertRedirect(route('report.show', 1));

        $report = Report::firstWhere('user_id', $user->id);
        $this->assertSame('open', $report->status);
        Storage::disk('local')->assertExists($report->attachment);
        $this->actingAs($user)->get(route('report'))->assertOk()->assertSee('Video does not play');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['admin.dashboard'],
            'users' => ['admin.users.index'],
            'courses' => ['admin.courses.index'],
            'categories' => ['admin.tags.index'],
            'reports' => ['admin.reports.index'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_admin_pages_open_for_admins_only(string $routeName): void
    {
        $this->course();
        Report::factory()->create();

        $this->actingAs(User::factory()->create()->assignRole('teacher'))->get(route($routeName))->assertForbidden();
        $this->actingAs(User::factory()->create()->assignRole('admin'))->get(route($routeName))->assertOk();
    }

    public function test_admin_can_change_a_users_role_but_not_their_own(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $user = User::factory()->create()->assignRole('member');

        $this->actingAs($admin)->put(route('admin.users.role', $user), ['role' => 'teacher']);
        $this->actingAs($admin)->put(route('admin.users.role', $admin), ['role' => 'member']);

        $this->assertSame(['teacher'], $user->fresh()->getRoleNames()->all());
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_admin_can_change_course_status(): void
    {
        $course = $this->course(['status' => 'waiting']);

        $this->actingAs(User::factory()->create()->assignRole('admin'))
            ->put(route('admin.courses.status', $course), ['status' => 'general']);

        $this->assertSame('general', $course->fresh()->status);
    }

    public function test_admin_can_resolve_a_report(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->create()->assignRole('admin'))->put(route('admin.reports.toggle', $report));

        $this->assertSame('resolved', $report->fresh()->status);
    }

    public function test_admin_can_rename_a_category(): void
    {
        $tag = Tag::findOrCreate('Old name');

        $this->actingAs(User::factory()->create()->assignRole('admin'))
            ->put(route('admin.tags.update', $tag), ['name' => 'New name'])
            ->assertSessionHasNoErrors();

        $this->assertSame('New name', $tag->fresh()->name);
    }

    public function test_admin_can_use_teacher_pages(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('admin'))->get('/teacher/courses/home')->assertOk();
    }

    public function test_course_html_is_cleaned_of_scripts(): void
    {
        $course = $this->course(['url' => 'safe-course']);
        AboutCourse::create([
            'course_id' => $course->id,
            'course_information' => '<p>Welcome<script>alert("x")</script><img src=x onerror=alert(1)></p>',
        ]);

        $this->get(route('course.view', 'safe-course'))
            ->assertOk()
            ->assertSee('Welcome')
            ->assertDontSee('alert("x")', false)
            ->assertDontSee('onerror', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function course(array $attributes = []): Courses
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        return Courses::factory()->create(['user_id' => $teacher->id, 'title' => 'Course '.fake()->unique()->word(), ...$attributes]);
    }
}
