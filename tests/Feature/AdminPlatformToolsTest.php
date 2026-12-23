<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\DemoLoginController;
use App\Models\Content;
use App\Models\Courses;
use App\Models\LearningPath;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\Setting;
use App\Models\Subscribers;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPlatformToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'teacher', 'member'] as $role) {
            Role::findOrCreate($role);
        }

        $this->admin = User::factory()->create()->assignRole('admin');
    }

    public function test_admin_creates_a_path_with_ordered_courses(): void
    {
        $first = Courses::factory()->create(['user_id' => $this->admin->id, 'title' => 'First course', 'url' => 'first-course']);
        $second = Courses::factory()->create(['user_id' => $this->admin->id, 'title' => 'Second course', 'url' => 'second-course']);

        $this->actingAs($this->admin)->post(route('admin.paths.store'), [
            'title' => 'Frontend path', 'summary' => 'From zero to frontend.', 'icon' => 'bx-code-alt',
            'color' => 'blue', 'level' => 'beginner', 'is_published' => '1',
            'courses' => [$first->id => 2, $second->id => 1],
        ])->assertRedirect();

        $path = LearningPath::where('slug', 'frontend-path')->firstOrFail();
        $this->assertTrue($path->is_published);
        $this->assertSame([$second->id, $first->id], $path->courses->pluck('id')->all());

        $this->get(route('paths.show', $path))->assertOk()->assertSee('Frontend path');

        $this->actingAs($this->admin)->delete(route('admin.paths.destroy', $path))->assertRedirect(route('admin.paths.index'));
        $this->assertModelMissing($path);
        $this->assertModelExists($first);
    }

    public function test_only_admins_reach_the_new_admin_pages(): void
    {
        $member = User::factory()->create()->assignRole('member');

        foreach (['admin.paths.index', 'admin.testimonials.index', 'admin.settings.edit'] as $route) {
            $this->actingAs($member)->get(route($route))->assertForbidden();
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
    }

    public function test_settings_change_the_notice_the_faq_and_demo_mode(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'announcement' => ['en' => 'New courses every week', 'ar' => 'دورات جديدة كل أسبوع'],
            'faq' => ['en' => "Is it free? :: Yes, most courses are.\nbroken line", 'ar' => ''],
            'demo_accounts' => '0',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame([['question' => 'Is it free?', 'answer' => 'Yes, most courses are.']], Setting::get('faq')['en']);
        $this->assertFalse(Setting::get('demo_accounts'));

        $this->get('/')->assertSee('New courses every week')->assertSee('Is it free?');
        $this->withSession(['locale' => 'ar'])->get('/')->assertSee('دورات جديدة كل أسبوع');
    }

    public function test_admin_hides_and_shows_testimonials(): void
    {
        $testimonial = Testimonial::factory()->create(['is_featured' => true]);

        $this->actingAs($this->admin)->put(route('admin.testimonials.feature', $testimonial))->assertRedirect();
        $this->assertFalse($testimonial->fresh()->is_featured);
    }

    public function test_member_sees_their_devices_and_signs_out_the_others(): void
    {
        config(['session.driver' => 'database']);
        $member = User::factory()->create()->assignRole('member');
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $member->id, 'ip_address' => '10.0.0.2', 'user_agent' => 'Mozilla/5.0 (iPhone) Safari/604.1', 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs($member)->get(route('account.sessions'))->assertOk()->assertSee('iOS');
        $this->actingAs($member)->delete(route('account.sessions.destroy'))->assertRedirect(route('account.sessions'));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
    }

    public function test_visitors_sharing_a_demo_account_do_not_see_or_sign_out_each_other(): void
    {
        config(['session.driver' => 'database', 'app.demo_accounts' => true]);
        $student = User::factory()->create(['email' => DemoLoginController::ACCOUNTS['student']])->assignRole('student');
        DB::table('sessions')->insert(['id' => 'other-visitor', 'user_id' => $student->id, 'ip_address' => '10.0.0.2', 'user_agent' => 'Mozilla/5.0 (iPhone) Safari/604.1', 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs($student)->get(route('account.sessions'))->assertOk()->assertDontSee('10.0.0.2')->assertDontSee('iOS');
        $this->actingAs($student)->delete(route('account.sessions.destroy'))->assertRedirect(route('account.sessions'));
        $this->assertDatabaseHas('sessions', ['id' => 'other-visitor']);
    }

    public function test_teacher_sees_where_students_stop_and_quiz_scores(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');
        $course = Courses::factory()->create(['user_id' => $teacher->id, 'title' => 'Analytics course', 'url' => 'analytics-course']);
        $intro = Content::factory()->create(['courses_id' => $course->id, 'title' => 'Intro lesson', 'type' => 'video', 'serial' => 1]);
        $quiz = Content::factory()->create(['courses_id' => $course->id, 'title' => 'Hard quiz', 'type' => 'quiz', 'serial' => 2]);

        $students = User::factory()->count(4)->create();
        foreach ($students as $index => $student) {
            Subscribers::create(['user_id' => $student->id, 'courses_id' => $course->id]);
            LessonCompletion::create(['user_id' => $student->id, 'content_id' => $intro->id, 'course_id' => $course->id]);
            if ($index === 0) {
                LessonCompletion::create(['user_id' => $student->id, 'content_id' => $quiz->id, 'course_id' => $course->id]);
                QuizAttempt::create(['user_id' => $student->id, 'content_id' => $quiz->id, 'score' => 3, 'total' => 4, 'answers' => []]);
            }
        }

        $this->actingAs($teacher)->get(route('teacher.course.analytics', $course->url))
            ->assertOk()
            ->assertSee('Most students stop before')
            ->assertSee('Hard quiz')
            ->assertSee('Average 75%');

        $this->actingAs(User::factory()->create()->assignRole('teacher'))->get(route('teacher.course.analytics', $course->url))->assertNotFound();
    }

    public function test_demo_activity_log_shows_sample_events_and_filters_them(): void
    {
        User::factory()->count(3)->create();

        $this->actingAs($this->admin)->get(route('admin.activity'))
            ->assertOk()
            ->assertSee('Sample entries for the demo')
            ->assertSee('Signed in');

        $this->actingAs($this->admin)->get(route('admin.activity', ['type' => 'refund']))
            ->assertOk()
            ->assertDontSee('Failed sign-in</span>', false);

        $this->actingAs($this->admin)->get(route('admin.activity', ['type' => 'nonsense']))->assertSessionHasErrors('type');
        $this->actingAs(User::factory()->create()->assignRole('member'))->get(route('admin.activity'))->assertForbidden();
    }
}
