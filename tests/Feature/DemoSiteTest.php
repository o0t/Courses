<?php

namespace Tests\Feature;

use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Projects;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_demo_data_fills_every_public_page(): void
    {
        $course = Courses::firstWhere('title', 'Laravel From Zero');
        $project = Projects::first();

        $this->assertSame(30, Courses::published()->count());
        $this->assertTrue(User::firstWhere('email', 'student@student.com')->hasRole('student'));

        $popular = Courses::orderByDesc('subscribers')->first();
        $this->get('/')->assertOk()->assertSee('Popular courses')->assertSee($popular->title);
        $this->get(route('course.view', $course->url))->assertOk()->assertSee('Foundations')->assertSee('Installing Laravel');
        $this->get(route('category', 'Web development'))->assertOk()->assertSee('HTML Basics');
        $this->get(route('projects.home'))->assertOk()->assertSee($project->name);
        $this->get(route('projects.details', $project->token))->assertOk();
        $this->get(route('articles.home', ['search' => 'Docker']))->assertOk()->assertSee('Docker for Absolute Beginners');
    }

    public function test_student_sees_progress_and_can_comment_on_a_subscribed_lesson(): void
    {
        $student = User::firstWhere('email', 'student@student.com');
        $course = Courses::firstWhere('title', 'HTML Basics');
        $lesson = Content::where('courses_id', $course->id)->lessons()->orderBy('serial')->first();

        $this->actingAs($student)->get(route('account.courses'))->assertOk()->assertSee('HTML Basics');
        $this->actingAs($student)->get(route('course.content.get', [$course->title, $lesson->token]))->assertRedirect(route('course.content', $course->title));
        $this->actingAs($student)->get(route('course.content', $course->title))->assertOk()->assertSee($lesson->title)->assertSee('Questions and discussion');

        $this->actingAs($student)
            ->post(route('course.comment.create', $lesson->token), ['comment' => 'Great lesson'])
            ->assertRedirect(route('course.content.get', [$course->title, $lesson->token]).'#comments');

        $this->assertTrue(Comments::where('user_id', $student->id)->where('comment', 'Great lesson')->exists());
    }

    public function test_users_cannot_comment_on_courses_they_did_not_join(): void
    {
        $outsider = User::factory()->create()->assignRole('student');
        $lesson = Content::lessons()->first();

        $this->actingAs($outsider)->post(route('course.comment.create', $lesson->token), ['comment' => 'Hello'])->assertForbidden();
    }

    public function test_teacher_dashboard_and_course_overview_show_real_numbers(): void
    {
        $teacher = User::firstWhere('email', 'test@test.com');
        $course = Courses::where('user_id', $teacher->id)->first();

        $this->actingAs($teacher)->get(route('teacher.courses.home'))->assertOk()->assertSee($course->title)->assertDontSee('example.com');
        $this->actingAs($teacher)->get(route('teacher.course.info', $course->url))->assertOk()->assertSee('New students per week');
    }

    public function test_unknown_category_returns_not_found(): void
    {
        $this->get(route('category', 'Nope'))->assertNotFound();
    }

    public function test_each_demo_account_lands_on_its_own_dashboard(): void
    {
        $landings = [
            'student' => route('home'),
            'teacher' => route('teacher.courses.home'),
            'assistant' => route('teacher.reviews'),
            'admin' => route('admin.dashboard'),
        ];

        config(['app.demo_accounts' => true]);

        foreach ($landings as $account => $landing) {
            $this->post(route('demo.login', $account))->assertRedirect($landing);
            $this->get($landing)->assertOk();
            $this->post(route('logout'));
        }
    }

    public function test_teacher_without_subscriptions_is_sent_from_student_home_to_course_management(): void
    {
        $teacher = User::where('email', 'test@test.com')->firstOrFail();

        $this->actingAs($teacher)->get(route('home'))->assertRedirect(route('teacher.courses.home'));
    }

    public function test_seeded_course_titles_make_working_links(): void
    {
        foreach (Courses::all() as $course) {
            foreach (array_filter([$course->original('title'), $course->translation('title', 'ar')]) as $title) {
                $this->assertDoesNotMatchRegularExpression('/[\/\\?#%]/', $title, "Course title breaks its link: {$title}");
            }
        }
    }
}
