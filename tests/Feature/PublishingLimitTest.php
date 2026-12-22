<?php

namespace Tests\Feature;

use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Anyone can sign in to the public demo, so a script must not be able to flood the public pages.
 */
class PublishingLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Content $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create()->assignRole('student');
        $course = Courses::factory()->create(['user_id' => User::factory()->create()->id]);
        Subscribers::create(['user_id' => $this->student->id, 'courses_id' => $course->id]);
        $this->lesson = Content::create(['courses_id' => $course->id, 'title' => 'Intro', 'type' => 'txt', 'content' => '<p>Hi</p>']);
        $this->actingAs($this->student);
    }

    public function test_new_comments_stop_after_ten_a_minute(): void
    {
        $url = route('course.comment.create', $this->lesson->token);

        for ($i = 1; $i <= 10; $i++) {
            $this->post($url, ['comment' => "Question {$i}"])->assertRedirect();
        }

        $this->post($url, ['comment' => 'One too many'])->assertTooManyRequests();
        $this->assertSame(10, Comments::count());

        $this->travel(61)->seconds();
        $this->post($url, ['comment' => 'After a minute'])->assertRedirect();
    }

    public function test_articles_and_projects_stop_after_five_a_minute_each(): void
    {
        foreach (['article.create.post', 'project.create.post'] as $route) {
            for ($i = 1; $i <= 5; $i++) {
                $this->post(route($route))->assertRedirect();
            }

            $this->post(route($route))->assertTooManyRequests();
        }

        $this->post(route('course.comment.create', $this->lesson->token), ['comment' => 'Still allowed'])->assertRedirect();
    }
}
