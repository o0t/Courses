<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LivePagesTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Courses $course;

    private Content $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $teacher = User::factory()->create()->assignRole('teacher');
        $this->student = User::factory()->create()->assignRole('student');
        $this->course = Courses::factory()->create(['user_id' => $teacher->id, 'title' => 'JS', 'url' => 'js']);
        Subscribers::create(['user_id' => $this->student->id, 'courses_id' => $this->course->id]);
        $this->lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'Intro', 'type' => 'txt', 'content' => '<p>Hi</p>']);
    }

    public function test_flash_alert_is_rendered_as_json_that_sweetalert_can_read(): void
    {
        $this->actingAs($this->student);
        toast('Saved!', 'success');

        $html = $this->get(route('home'))->assertOk()->getContent();

        preg_match('#<script type="application/json" class="flash-alert">(.+?)</script>#s', $html, $match);
        $this->assertNotEmpty($match, 'The flash alert holder is missing.');

        $alert = json_decode($match[1], true);
        $this->assertSame('Saved!', ($alert['config'] ?? $alert)['title']);
        $this->assertStringContainsString('window.showFlashAlert', $html);
    }

    public function test_flash_alert_is_shown_only_once(): void
    {
        $this->actingAs($this->student);
        toast('Once only', 'success');

        $this->get(route('home'))->assertSee('Once only');
        $this->get(route('home'))->assertDontSee('Once only');
    }

    public function test_layout_loads_the_live_script(): void
    {
        $this->actingAs($this->student)->get(route('home'))->assertSee('js/live.js', false);
    }

    public function test_completing_a_lesson_keeps_its_alert_through_the_lesson_redirect(): void
    {
        $this->actingAs($this->student)
            ->post(route('course.content.complete', ['title' => 'JS', 'token' => $this->lesson->token]))
            ->assertRedirect();

        $this->followingRedirects()
            ->get(route('course.content.get', ['title' => 'JS', 'token' => $this->lesson->token]))
            ->assertOk();

        $this->get(route('course.content', 'JS'))->assertSee('Completed');
    }

    public function test_lesson_page_marks_the_parts_that_update_live(): void
    {
        $html = $this->actingAs($this->student)->get(route('course.content', 'JS'))->assertOk()->getContent();

        foreach (['id="lesson-actions"', 'id="lesson-sidebar"', 'id="lesson-progress"', 'id="comments"', 'data-live-poll="15"'] as $marker) {
            $this->assertStringContainsString($marker, $html);
        }
    }

    public function test_comment_sent_in_the_background_appears_on_the_returned_page(): void
    {
        $response = $this->actingAs($this->student)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-Live' => '1'])
            ->followingRedirects()
            ->post(route('course.comment.create', $this->lesson->token), ['comment' => 'Live question here']);

        $response->assertOk()->assertSee('Live question here')->assertSee('flash-alert', false);
        $this->assertDatabaseHas('comments', ['user_id' => $this->student->id, 'content_id' => $this->lesson->id]);
    }

    public function test_page_header_stacks_title_and_actions_on_small_screens(): void
    {
        $this->actingAs($this->student)->get(route('home'))
            ->assertSee('col-12 col-md-auto', false)
            ->assertDontSee('btn-lg', false);
    }
}
