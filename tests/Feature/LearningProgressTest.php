<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Courses;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningProgressTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Courses $course;

    private Content $lesson;

    private Content $quiz;

    private Content $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->student = User::factory()->create()->assignRole('student');
        $this->course = Courses::factory()->create(['user_id' => $this->teacher->id, 'title' => 'JS', 'url' => 'js']);
        Subscribers::create(['user_id' => $this->student->id, 'courses_id' => $this->course->id]);

        $this->lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'Intro', 'type' => 'txt', 'content' => '<p>Hi</p>']);
        $this->quiz = Content::create(['courses_id' => $this->course->id, 'title' => 'Quiz', 'type' => 'quiz', 'content' => json_encode(['questions' => [
            ['question' => 'One?', 'options' => ['a', 'b'], 'answer' => 0],
            ['question' => 'Two?', 'options' => ['a', 'b'], 'answer' => 1],
            ['question' => 'Three?', 'options' => ['a', 'b', 'c'], 'answer' => 2],
        ]])]);
        $this->exercise = Content::create(['courses_id' => $this->course->id, 'title' => 'Lab', 'type' => 'exercise', 'content' => json_encode([
            'instructions' => 'Write sum', 'starter' => 'function sum(a, b) {}', 'tests' => [['name' => 'adds', 'code' => 'sum(1, 2) === 3']],
        ])]);
    }

    private function lessonRoute(string $name, Content $lesson): string
    {
        return route($name, ['title' => 'JS', 'token' => $lesson->token]);
    }

    public function test_lesson_completes_on_its_own_without_a_button(): void
    {
        $this->actingAs($this->student)->get(route('course.content', 'JS'))
            ->assertOk()
            ->assertDontSee('Mark as done')
            ->assertSee('lesson-autocomplete.js')
            ->assertSee('0% of the course');

        $this->postJson($this->lessonRoute('course.content.complete', $this->lesson))
            ->assertOk()
            ->assertJson(['completed' => true, 'new' => true]);

        // Calling it again never undoes the lesson.
        $this->postJson($this->lessonRoute('course.content.complete', $this->lesson))->assertJson(['new' => false]);
        $this->assertDatabaseHas('lesson_completions', ['user_id' => $this->student->id, 'content_id' => $this->lesson->id]);

        $this->get(route('course.content', 'JS'))->assertSee('Completed')->assertDontSee('lesson-autocomplete.js');
    }

    public function test_moving_to_the_next_lesson_completes_the_current_one(): void
    {
        $this->actingAs($this->student)->get($this->lessonRoute('course.content.next', $this->lesson))->assertRedirect();

        $this->assertDatabaseHas('lesson_completions', ['user_id' => $this->student->id, 'content_id' => $this->lesson->id]);
    }

    public function test_non_subscribers_cannot_record_progress(): void
    {
        $stranger = User::factory()->create()->assignRole('student');

        $this->actingAs($stranger)->post($this->lessonRoute('course.content.complete', $this->lesson))->assertForbidden();
        $this->actingAs($stranger)->post($this->lessonRoute('course.content.quiz', $this->quiz), ['answers' => [0, 1, 2]])->assertForbidden();
        $this->actingAs($stranger)->postJson($this->lessonRoute('course.content.exercise', $this->exercise))->assertForbidden();
        $this->assertSame(0, LessonCompletion::count());
    }

    public function test_quiz_is_graded_on_the_server_and_passing_completes_it(): void
    {
        $this->actingAs($this->student)->post($this->lessonRoute('course.content.quiz', $this->quiz), ['answers' => [0, 0, 0]]);

        $this->assertSame(1, QuizAttempt::first()->score);
        $this->assertFalse(LessonCompletion::where('content_id', $this->quiz->id)->exists());

        $this->post($this->lessonRoute('course.content.quiz', $this->quiz), ['answers' => [0, 1, 2]]);

        $this->assertSame(3, QuizAttempt::latest('id')->first()->score);
        $this->assertTrue(LessonCompletion::where('content_id', $this->quiz->id)->exists());
    }

    public function test_quiz_requires_every_answer(): void
    {
        $this->actingAs($this->student)->post($this->lessonRoute('course.content.quiz', $this->quiz), ['answers' => [0]])
            ->assertSessionHasErrors('answers');

        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_correct_answers_are_hidden_until_the_quiz_is_passed(): void
    {
        $this->actingAs($this->student)->get($this->lessonRoute('course.content.get', $this->quiz));

        $this->get(route('course.content', 'JS'))->assertOk()->assertSee('Three?')->assertDontSee('bg-green-lt" ', false);
    }

    public function test_quizzes_and_exercises_cannot_be_marked_done_by_hand(): void
    {
        $this->actingAs($this->student)->post($this->lessonRoute('course.content.complete', $this->quiz))->assertStatus(422);
    }

    public function test_solving_an_exercise_completes_it(): void
    {
        $this->actingAs($this->student)->postJson($this->lessonRoute('course.content.exercise', $this->exercise))
            ->assertOk()->assertJson(['completed' => true]);

        $this->assertTrue(LessonCompletion::where('content_id', $this->exercise->id)->exists());
        $this->postJson($this->lessonRoute('course.content.exercise', $this->lesson))->assertNotFound();
    }

    public function test_code_lab_renders_with_its_tests(): void
    {
        $this->actingAs($this->student)->get($this->lessonRoute('course.content.get', $this->exercise));

        $this->get(route('course.content', 'JS'))->assertOk()->assertSee('data-code-lab', false)->assertSee('sum(1, 2) === 3')->assertSee('js/code-lab.js');
    }

    public function test_teacher_builds_a_quiz(): void
    {
        $this->actingAs($this->teacher)->get(route('teacher.course.interactive.create', ['js', 'quiz']))->assertOk();

        $this->post(route('teacher.course.interactive.store', ['js', 'quiz']), [
            'title' => 'Checkpoint',
            'questions' => [['question' => 'Pick b', 'options' => ['a', 'b'], 'answer' => 1]],
        ])->assertRedirect(route('teacher.course.contents.home', 'js'));

        $quiz = Content::where('title', 'Checkpoint')->firstOrFail();
        $this->assertTrue($quiz->isQuiz());
        $this->assertSame([['question' => 'Pick b', 'options' => ['a', 'b'], 'answer' => 1]], $quiz->quizQuestions());
    }

    public function test_quiz_answer_must_point_to_an_option(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.course.interactive.store', ['js', 'quiz']), [
            'title' => 'Broken',
            'questions' => [['question' => 'Q', 'options' => ['a', 'b'], 'answer' => 5]],
        ])->assertSessionHasErrors('questions.0.answer');
    }

    public function test_teacher_builds_an_exercise_and_others_cannot_edit_it(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.course.interactive.store', ['js', 'exercise']), [
            'title' => 'Double it',
            'instructions' => 'Return n * 2',
            'starter' => 'function double(n) {}',
            'tests' => [['name' => 'doubles', 'code' => 'double(2) === 4']],
        ]);

        $exercise = Content::where('title', 'Double it')->firstOrFail();
        $this->assertSame('double(2) === 4', $exercise->exercise()['tests'][0]['code']);

        $other = User::factory()->create()->assignRole('teacher');
        $this->actingAs($other)->get(route('teacher.course.interactive.edit', $exercise))->assertForbidden();
    }

    public function test_student_home_shows_continue_card_progress_and_streak(): void
    {
        LessonCompletion::create(['user_id' => $this->student->id, 'content_id' => $this->lesson->id, 'course_id' => $this->course->id]);

        $this->actingAs($this->student)->get(route('home'))
            ->assertOk()
            ->assertSee('Continue where you left off')
            ->assertSee('JS')
            ->assertSee('33%')
            ->assertSee('Daily streak');
    }

    public function test_my_courses_uses_completed_lessons_for_progress(): void
    {
        LessonCompletion::create(['user_id' => $this->student->id, 'content_id' => $this->lesson->id, 'course_id' => $this->course->id]);

        $this->actingAs($this->student)->get(route('account.courses'))->assertOk()->assertSee('33%');
    }

    public function test_finished_video_counts_down_to_the_next_lesson(): void
    {
        $video = Content::create(['courses_id' => $this->course->id, 'title' => 'Video lesson', 'type' => 'video', 'file_name' => 'demo-lesson-5s.mp4', 'extension' => 'mp4', 'serial' => 0]);

        $this->actingAs($this->student)->get($this->lessonRoute('course.content.get', $video))->assertRedirect();

        $this->get(route('course.content', 'JS'))
            ->assertOk()
            ->assertSee('lesson-next-countdown.js')
            ->assertSee('data-next-title="Intro"', false)
            ->assertSee(e($this->lessonRoute('course.content.next', $video)), false);
    }

    public function test_demo_media_files_exist_and_are_short(): void
    {
        $this->assertFileExists(public_path('images/Seeder/demo-lesson-5s.mp4'));
        $this->assertLessThan(1024 * 1024, filesize(public_path('images/Seeder/demo-lesson-5s.mp4')));
        $this->assertStringStartsWith('%PDF-', file_get_contents(public_path('images/Seeder/demo-lesson-handout.pdf')));
    }
}
