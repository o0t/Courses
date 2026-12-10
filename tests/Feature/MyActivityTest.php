<?php

namespace Tests\Feature;

use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Likes;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MyActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_sees_their_own_likes_questions_replies_and_notes(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $course = Courses::factory()->create(['user_id' => $other->id, 'title' => 'JS course', 'url' => 'js-course']);
        $lesson = Content::factory()->create(['courses_id' => $course->id, 'title' => 'Closures lesson', 'type' => 'txt']);

        Likes::create(['user_id' => $member->id, 'content_id' => $lesson->id]);
        $question = Comments::create(['user_id' => $other->id, 'content_id' => $lesson->id, 'comment' => 'Teacher question here', 'token' => Str::uuid()]);
        Comments::create(['user_id' => $member->id, 'content_id' => $lesson->id, 'parent_id' => $question->id, 'comment' => 'My helpful reply', 'token' => Str::uuid()]);
        Comments::create(['user_id' => $member->id, 'content_id' => $lesson->id, 'comment' => 'My own question', 'token' => Str::uuid()]);
        Note::create(['user_id' => $member->id, 'content_id' => $lesson->id, 'note' => 'Remember the scope chain', 'token' => Str::uuid()]);
        Note::create(['user_id' => $other->id, 'content_id' => $lesson->id, 'note' => 'Someone else note', 'token' => Str::uuid()]);

        $this->actingAs($member)->get(route('account.activity'))
            ->assertOk()
            ->assertSee('Closures lesson')
            ->assertSee('My helpful reply')
            ->assertSee('Teacher question here')
            ->assertSee('My own question')
            ->assertSee('Remember the scope chain')
            ->assertDontSee('Someone else note');

        $this->actingAs($member)->get(route('account.activity', ['tab' => 'notes']))
            ->assertOk()
            ->assertSee('Remember the scope chain')
            ->assertDontSee('My helpful reply');

        $this->actingAs($member)->get(route('account.courses'))->assertSee(route('account.activity'));
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('account.activity'))->assertRedirect(route('login'));
    }
}
