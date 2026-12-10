<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Courses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Courses $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->course = Courses::factory()->create(['user_id' => $this->teacher->id, 'title' => 'Draft Course', 'url' => 'draft-course', 'status' => Courses::STATUS_DRAFT]);
        Content::create(['courses_id' => $this->course->id, 'title' => 'Lesson one', 'type' => 'txt', 'content' => '<p>Hi</p>']);
    }

    public function test_draft_courses_are_hidden_from_the_public(): void
    {
        $this->get(route('course.view', 'draft-course'))->assertNotFound();
        $this->postJson(route('course.search'), ['search' => 'Draft'])->assertExactJson([]);
        $this->actingAs($this->teacher)->get(route('course.view', 'draft-course'))->assertOk();
    }

    public function test_students_cannot_join_an_unpublished_course(): void
    {
        $student = User::factory()->create()->assignRole('student');

        $this->actingAs($student)->post(route('course.subscribe', 'Draft Course'))->assertNotFound();
    }

    public function test_teacher_sends_course_for_review_and_admin_publishes_it(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($this->teacher)->post(route('teacher.course.submit', 'draft-course'));
        $this->assertSame(Courses::STATUS_IN_REVIEW, $this->course->fresh()->status);
        $this->assertNotNull($this->course->fresh()->submitted_at);

        $this->actingAs($admin)->get(route('admin.courses.index'))->assertOk()->assertSee('Draft Course');
        $this->actingAs($admin)->put(route('admin.courses.approve', $this->course));

        $this->assertTrue($this->course->fresh()->isPublished());
        $this->get(route('course.view', 'draft-course'))->assertOk();
    }

    public function test_admin_can_request_changes_with_a_note(): void
    {
        $this->course->update(['status' => Courses::STATUS_IN_REVIEW]);

        $this->actingAs(User::factory()->create()->assignRole('admin'))
            ->put(route('admin.courses.reject', $this->course), ['review_note' => 'Add a project section'])
            ->assertSessionHasNoErrors();

        $this->assertSame(Courses::STATUS_DRAFT, $this->course->fresh()->status);
        $this->actingAs($this->teacher)->get(route('teacher.course.info', 'draft-course'))->assertSee('Add a project section');
    }

    public function test_teachers_cannot_approve_courses(): void
    {
        $this->course->update(['status' => Courses::STATUS_IN_REVIEW]);

        $this->actingAs($this->teacher)->put(route('admin.courses.approve', $this->course))->assertForbidden();
        $this->assertFalse($this->course->fresh()->isPublished());
    }

    public function test_assistant_opens_lessons_but_cannot_edit_the_curriculum(): void
    {
        $assistant = User::factory()->create(['email' => 'ta@example.com'])->assignRole('student');

        $this->actingAs($this->teacher)->post(route('teacher.course.assistants.store', 'draft-course'), ['email' => 'ta@example.com']);

        $this->assertTrue($this->course->hasAssistant($assistant));
        $this->assertTrue($assistant->fresh()->hasRole('assistant'));
        $this->actingAs($assistant)->get(route('course.content', 'Draft Course'))->assertOk()->assertSee('Lesson one');
        $this->actingAs($assistant)->get(route('teacher.course.contents.home', 'draft-course'))->assertForbidden();
    }

    public function test_suspended_users_are_signed_out_and_cannot_sign_in(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $student = User::factory()->create(['email' => 'blocked@example.com'])->assignRole('student');

        $this->actingAs($admin)->put(route('admin.users.suspension', $student));
        $this->assertTrue($student->fresh()->isSuspended());

        $this->actingAs($student->fresh())->get(route('account.settings'))->assertRedirect(route('login'));
        $this->assertGuest();

        config(['app.demo_accounts' => false]);
        $this->post(route('login'), ['email_username' => 'blocked@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email_username');
        $this->assertGuest();
    }

    public function test_admin_cannot_suspend_themselves(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->put(route('admin.users.suspension', $admin));

        $this->assertFalse($admin->fresh()->isSuspended());
    }
}
