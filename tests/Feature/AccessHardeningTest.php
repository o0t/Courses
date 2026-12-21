<?php

namespace Tests\Feature;

use App\Models\Articles;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Likes;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Courses $course;

    private Content $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->student = User::factory()->create()->assignRole('student');
        $this->course = Courses::factory()->create(['user_id' => $this->teacher->id, 'title' => 'JS Course', 'url' => 'js']);
        $this->lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'Intro', 'type' => 'txt']);
    }

    public function test_only_enrolled_students_can_like_save_or_note_a_lesson(): void
    {
        $this->actingAs($this->student);

        $this->postJson(route('course.content.like', $this->lesson->token))->assertForbidden();
        $this->postJson(route('course.content.archive', $this->lesson->token))->assertForbidden();
        $this->postJson(route('course.content.note', $this->lesson->token), ['note' => 'x'])->assertForbidden();

        $this->course->enroll($this->student);

        $this->postJson(route('course.content.like', $this->lesson->token))->assertExactJson(['active' => true]);
        $this->postJson(route('course.content.like', $this->lesson->token))->assertExactJson(['active' => false]);
        $this->assertSame(0, Likes::count());
    }

    public function test_opening_a_link_cannot_like_a_lesson(): void
    {
        $this->course->enroll($this->student);

        $this->actingAs($this->student)->get('/content/'.$this->lesson->token.'/like')->assertMethodNotAllowed();
    }

    public function test_the_course_image_must_be_an_image(): void
    {
        Storage::fake('public');
        $fields = ['title' => 'JS Course', 'course-url' => 'js', 'level' => 'beginner'];

        $this->actingAs($this->teacher)
            ->post(route('teacher.course.settings.update', 'js'), $fields + ['image' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')])
            ->assertSessionHasErrors('image');
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->post(route('teacher.course.settings.update', 'js'), $fields + ['image' => UploadedFile::fake()->image('cover.png')])->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.png', $this->course->fresh()->photo);
    }

    public function test_changing_the_course_address_opens_the_new_address(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('teacher.course.settings.update', 'js'), ['title' => 'JS Course', 'course-url' => 'javascript', 'level' => 'beginner'])
            ->assertRedirect(route('teacher.course.settings', 'javascript'));
    }

    public function test_the_lesson_counter_follows_the_lessons(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.course.contents.create', 'js'), ['content_type' => 'writing', 'title' => 'Variables', 'txt_content' => '<p>Some long text</p>']);
        $this->assertSame(2, (int) $this->course->fresh()->count_lessons);

        $this->delete(route('teacher.course.contents.delete', $this->lesson));
        $this->assertSame(1, (int) $this->course->fresh()->count_lessons);
    }

    public function test_private_articles_and_draft_videos_are_not_public(): void
    {
        Articles::create(['user_id' => $this->student->id, 'courses_id' => $this->course->id, 'name' => 'n', 'title' => 'Mine', 'article' => 'x', 'token' => 'abc', 'url' => 'u', 'image' => 'articles.png', 'status' => 'private']);
        $this->get(route('articles.details', 'abc'))->assertNotFound();

        $this->get(route('course.introductory_video', 'js'))->assertOk();
        $this->course->update(['status' => Courses::STATUS_DRAFT]);
        $this->get(route('course.introductory_video', 'js'))->assertNotFound();
    }

    public function test_the_shared_demo_admin_cannot_lock_visitors_out(): void
    {
        config(['app.demo_accounts' => true]);
        $admin = User::factory()->create(['email' => 'admin@admin.com'])->assignRole('admin');
        $demoStudent = User::factory()->create(['email' => 'student@student.com'])->assignRole('student');

        $this->actingAs($admin);
        $this->put(route('admin.settings.update'), ['demo_accounts' => '0']);
        $this->put(route('admin.users.suspension', $demoStudent));
        $this->put(route('admin.users.role', $demoStudent), ['role' => 'admin']);

        $this->assertNull(Setting::get('demo_accounts'));
        $this->assertFalse($demoStudent->fresh()->isSuspended());
        $this->assertTrue($demoStudent->fresh()->hasRole('student'));
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('cannot turn demo mode off');
    }
}
