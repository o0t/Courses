<?php

namespace Tests\Feature;

use App\Models\Articles;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Note;
use App\Models\Projects;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Tags\Tag;
use Tests\TestCase;

/**
 * Forms that used to need an upload, which the public demo turns off.
 */
class DemoFormsTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Courses $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create();
        $this->course = Courses::factory()->create(['user_id' => User::factory()->create()->id, 'title' => 'HTML Basics']);
    }

    public function test_a_student_can_post_an_article_without_an_image_in_the_demo(): void
    {
        config(['app.demo_accounts' => true]);

        $this->actingAs($this->student)->post(route('article.create.post'), [
            'name' => 'My notes',
            'title' => 'What I learned about HTML',
            'article' => '<p>Semantic tags matter.</p>',
            'courses' => 'HTML Basics',
        ])->assertSessionHasNoErrors();

        $article = Articles::sole();
        $this->assertSame('articles.png', $article->image);
        $this->assertSame(10, strlen($article->token));
        $this->assertNotSame(session()->token(), $article->token);
    }

    public function test_an_article_still_needs_an_image_outside_the_demo(): void
    {
        config(['app.demo_accounts' => false]);

        $this->actingAs($this->student)->post(route('article.create.post'), [
            'name' => 'My notes', 'title' => 'What I learned', 'courses' => 'HTML Basics',
        ])->assertSessionHasErrors('image');

        $this->assertSame('The image field is required.', session('toast.message'));
    }

    public function test_a_student_can_share_a_project_without_an_image_in_the_demo(): void
    {
        config(['app.demo_accounts' => true]);

        $this->actingAs($this->student)->post(route('project.create.post'), [
            'name' => 'Portfolio',
            'description' => 'My first site',
            'courses' => 'HTML Basics',
        ])->assertSessionHasNoErrors();

        $project = Projects::sole();
        $this->assertSame('projects.png', $project->image_out);
        $this->assertNotSame(session()->token(), $project->token);
    }

    public function test_an_admin_can_add_a_category_without_an_image_in_the_demo(): void
    {
        config(['app.demo_accounts' => true]);
        Role::findOrCreate('admin');
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->post(route('admin.tags.store'), ['name' => 'Game development'])->assertSessionHasNoErrors();

        $this->assertSame('other.png', Tag::findFromString('Game development')->img);
    }

    public function test_deleting_a_category_in_the_demo_keeps_its_image_file(): void
    {
        config(['app.demo_accounts' => true]);
        Role::findOrCreate('admin');
        $admin = User::factory()->create()->assignRole('admin');
        $tag = Tag::findOrCreate('Web development');
        $tag->img = 'web-development.png';
        $tag->save();

        $this->actingAs($admin)->delete(route('admin.tags.destroy', $tag));

        $this->assertFileExists(public_path('images/Tags/web-development.png'));
    }

    public function test_notes_and_courses_get_their_own_random_token(): void
    {
        $lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'Intro', 'type' => 'txt']);
        $this->course->enroll($this->student);

        $this->actingAs($this->student)->postJson(route('course.content.note', $lesson->token), ['note' => 'Remember alt text'])->assertOk();

        $note = Note::sole();
        $this->assertSame(40, strlen($note->token));
        $this->assertNotSame(session()->token(), $note->token);
    }
}
