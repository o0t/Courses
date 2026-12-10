<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\ProjectSubmission;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewsAndCertificatesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Courses $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->student = User::factory()->create(['first_name' => 'Sara', 'last_name' => 'Ahmed'])->assignRole('student');
        $this->course = Courses::factory()->create(['user_id' => $this->teacher->id, 'title' => 'Web', 'url' => 'web']);
        Subscribers::create(['user_id' => $this->student->id, 'courses_id' => $this->course->id]);
    }

    public function test_subscriber_submits_a_project(): void
    {
        $this->actingAs($this->student)->post(route('account.projects.store'), [
            'course_id' => $this->course->id,
            'title' => 'Portfolio',
            'repository_url' => 'https://github.com/sara/portfolio',
        ])->assertRedirect(route('account.projects'));

        $this->assertDatabaseHas('project_submissions', ['user_id' => $this->student->id, 'status' => 'pending']);
        $this->get(route('account.projects'))->assertOk()->assertSee('Portfolio')->assertSee('Waiting for review');
    }

    public function test_project_links_must_be_web_links_and_course_must_be_joined(): void
    {
        $this->actingAs($this->student)->post(route('account.projects.store'), [
            'course_id' => $this->course->id, 'title' => 'Bad', 'repository_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('repository_url');

        $other = Courses::factory()->create(['user_id' => $this->teacher->id]);
        $this->post(route('account.projects.store'), [
            'course_id' => $other->id, 'title' => 'Not mine', 'repository_url' => 'https://github.com/x/y',
        ])->assertForbidden();
    }

    public function test_teacher_and_assistant_review_projects_but_other_teachers_cannot(): void
    {
        $submission = ProjectSubmission::factory()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'title' => 'Landing page']);

        $this->actingAs($this->teacher)->get(route('teacher.reviews'))->assertOk()->assertSee('Landing page');
        $this->put(route('teacher.reviews.project', $submission), ['decision' => 'approved', 'grade' => 90, 'feedback' => 'Great work'])->assertSessionHasNoErrors();
        $this->assertSame(['approved', 90], [$submission->fresh()->status, $submission->fresh()->grade]);

        $assistant = User::factory()->create()->assignRole('assistant');
        $this->course->assistants()->attach($assistant->id);
        $second = ProjectSubmission::factory()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
        $this->actingAs($assistant)->put(route('teacher.reviews.project', $second), ['decision' => 'changes_requested', 'feedback' => 'Fix the menu'])->assertSessionHasNoErrors();
        $this->assertSame('changes_requested', $second->fresh()->status);

        $stranger = User::factory()->create()->assignRole('teacher');
        $this->actingAs($stranger)->get(route('teacher.reviews'))->assertOk()->assertDontSee('Landing page');
        $this->actingAs($stranger)->put(route('teacher.reviews.project', $second), ['decision' => 'approved', 'grade' => 1, 'feedback' => 'hacked'])->assertForbidden();
    }

    public function test_students_cannot_open_the_review_desk(): void
    {
        $this->actingAs($this->student)->get(route('teacher.reviews'))->assertForbidden();
    }

    public function test_student_resends_a_project_after_changes(): void
    {
        $submission = ProjectSubmission::factory()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'status' => 'changes_requested']);

        $this->actingAs($this->student)->put(route('account.projects.resubmit', $submission), ['repository_url' => 'https://github.com/sara/v2']);

        $this->assertSame(['pending', 'https://github.com/sara/v2'], [$submission->fresh()->status, $submission->fresh()->repository_url]);
    }

    public function test_staff_reply_removes_the_question_from_the_unanswered_list(): void
    {
        $lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'Intro', 'type' => 'txt']);
        $question = Comments::create(['user_id' => $this->student->id, 'content_id' => $lesson->id, 'comment' => 'How do forms work?', 'token' => Str::uuid()]);

        $this->actingAs($this->teacher)->get(route('teacher.reviews', ['tab' => 'questions']))->assertSee('How do forms work?');

        $this->post(route('course.comment.reply', $question->token), ['comment' => 'Watch part two', 'back' => 'reviews'])
            ->assertRedirect(route('teacher.reviews', ['tab' => 'questions']));

        $this->get(route('teacher.reviews', ['tab' => 'questions']))->assertDontSee('How do forms work?');
        $this->actingAs($this->student)->get(route('course.content', 'Web'))->assertSee('Watch part two');
    }

    public function test_finishing_the_last_lesson_issues_a_certificate_with_a_public_page(): void
    {
        $first = Content::create(['courses_id' => $this->course->id, 'title' => 'One', 'type' => 'txt']);
        $last = Content::create(['courses_id' => $this->course->id, 'title' => 'Two', 'type' => 'txt']);

        $this->actingAs($this->student)->post(route('course.content.complete', ['title' => 'Web', 'token' => $first->token]));
        $this->assertSame(0, Certificate::count());

        $this->post(route('course.content.complete', ['title' => 'Web', 'token' => $last->token]));
        $certificate = Certificate::firstOrFail();
        $this->assertMatchesRegularExpression('/^RQB-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $certificate->code);

        $this->get(route('account.certificates'))->assertSee($certificate->code, false);

        auth()->logout();
        $this->get(route('certificates.show', $certificate))->assertOk()->assertSee('Sara Ahmed')->assertSee('Web')->assertSee('Verified certificate');
        $this->get(route('certificates.verify', ['code' => strtolower($certificate->code)]))->assertRedirect(route('certificates.show', $certificate));
        $this->get(route('certificates.verify', ['code' => 'RQB-NOPE-NOPE']))->assertOk()->assertSee('No certificate has the ID');
    }

    public function test_teacher_finishing_own_course_gets_no_certificate(): void
    {
        $lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'Only', 'type' => 'txt']);

        $this->actingAs($this->teacher)->post(route('course.content.complete', ['title' => 'Web', 'token' => $lesson->token]));

        $this->assertSame(0, Certificate::count());
    }
}
