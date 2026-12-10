<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function guestPages(): array
    {
        return [
            'homepage' => ['/'],
            'projects' => ['/projects'],
            'articles' => ['/articles'],
            'login' => ['/login'],
            'register' => ['/register'],
            'password reset' => ['/password/reset'],
        ];
    }

    #[DataProvider('guestPages')]
    public function test_guest_pages_render(string $path): void
    {
        $this->get($path)->assertOk();
    }

    public function test_course_page_renders(): void
    {
        $course = $this->createCourse(User::factory()->create());

        $this->get('/course/'.$course->url)->assertOk()->assertSee($course->title);
    }

    public function test_owner_and_subscriber_can_open_course_content(): void
    {
        $teacher = User::factory()->create();
        $course = $this->createCourse($teacher);
        $this->createContent($course);

        $this->actingAs($teacher)->get('/course/'.$course->title.'/content')->assertOk();

        $student = User::factory()->create();
        Subscribers::create(['user_id' => $student->id, 'courses_id' => $course->id]);

        $this->actingAs($student)->get('/course/'.$course->title.'/content')->assertOk();
    }

    public function test_non_subscriber_is_sent_back_to_the_course_page(): void
    {
        $course = $this->createCourse(User::factory()->create());
        $this->createContent($course);

        $this->actingAs(User::factory()->create())
            ->get('/course/'.$course->title.'/content')
            ->assertRedirect(route('course.view', ['title' => $course->url]));
    }

    public function test_next_lesson_moves_forward_without_previous_activity(): void
    {
        $teacher = User::factory()->create();
        $course = $this->createCourse($teacher);
        $first = $this->createContent($course);
        $second = $this->createContent($course);

        $this->actingAs($teacher)
            ->get('/course/'.$course->title.'/content/'.$first->token.'/next')
            ->assertRedirect(route('course.content', ['title' => $course->title]));

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $teacher->id,
            'courses_id' => $course->id,
            'serial' => $second->serial,
        ]);
    }

    private function createCourse(User $teacher): Courses
    {
        return Courses::factory()->create(['user_id' => $teacher->id, 'title' => 'Course '.Str::random(6)]);
    }

    private function createContent(Courses $course): Content
    {
        return Content::create([
            'courses_id' => $course->id,
            'title' => 'Lesson '.Str::random(4),
            'type' => 'txt',
            'content' => 'Lesson text',
            'token' => (string) Str::uuid(),
        ]);
    }
}
