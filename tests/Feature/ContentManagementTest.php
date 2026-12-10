<?php

namespace Tests\Feature;

use App\Models\AboutCourse;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Courses $course;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('content');
        Storage::fake('public');

        Role::findOrCreate('teacher', 'web');
        $this->teacher = $this->makeTeacher();
        $this->course = Courses::factory()->create([
            'user_id' => $this->teacher->id,
            'title' => 'Laravel Course',
            'url' => 'laravel-course',
        ]);
    }

    public function test_teacher_can_add_a_text_lesson(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('teacher.course.contents.create', $this->course->url), [
                'content_type' => 'writing',
                'title' => 'Intro',
                'txt_content' => 'Welcome to the course text.',
                'allow_comments' => 'on',
            ])
            ->assertRedirect();

        $content = Content::firstWhere('title', 'Intro');
        $this->assertSame('txt', $content->type);
        $this->assertSame('yes', $content->allow_comments);
        $this->assertTrue(Str::isUuid($content->token));
        $this->assertTrue($this->course->content()->whereKey($content->id)->exists());
    }

    public function test_teacher_can_upload_a_video_and_a_pdf(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.course.contents.create', $this->course->url), [
            'content_type' => 'upload',
            'title' => 'Video lesson',
            'file' => UploadedFile::fake()->create('lesson.mp4', 500, 'video/mp4'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->teacher)->post(route('teacher.course.contents.create', $this->course->url), [
            'content_type' => 'upload',
            'title' => 'Slides',
            'file' => UploadedFile::fake()->create('slides.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $video = Content::firstWhere('title', 'Video lesson');
        $pdf = Content::firstWhere('title', 'Slides');

        $this->assertSame(['video', 'mp4'], [$video->type, $video->extension]);
        $this->assertSame(['file', 'pdf'], [$pdf->type, $pdf->extension]);
        Storage::disk('content')->assertExists([$video->file_name, $pdf->file_name]);
    }

    public function test_upload_rejects_unknown_file_types(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.course.contents.create', $this->course->url), [
            'content_type' => 'upload',
            'title' => 'Script',
            'file' => UploadedFile::fake()->create('evil.php', 1),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('contents', ['title' => 'Script']);
    }

    public function test_teacher_cannot_add_content_to_someone_elses_course(): void
    {
        $this->actingAs($this->makeTeacher())
            ->post(route('teacher.course.contents.create', $this->course->url), [
                'content_type' => 'section',
                'title_section' => 'Hijack',
            ])
            ->assertNotFound();
    }

    public function test_other_teachers_cannot_edit_update_or_delete_content(): void
    {
        $content = $this->lesson();
        $other = $this->makeTeacher();

        $this->actingAs($other)->get(route('teacher.course.contents.edit', $content))->assertForbidden();
        $this->actingAs($other)->put(route('teacher.course.contents.update', $content), ['title' => 'Changed', 'txt_content' => 'Changed text here'])->assertForbidden();
        $this->actingAs($other)->delete(route('teacher.course.contents.delete', $content))->assertForbidden();

        $this->assertDatabaseHas('contents', ['id' => $content->id, 'title' => $content->title]);
    }

    public function test_teacher_can_edit_a_text_lesson(): void
    {
        $content = $this->lesson();

        $this->actingAs($this->teacher)->get(route('teacher.course.contents.edit', $content))->assertOk()->assertSee($content->title);

        $this->actingAs($this->teacher)
            ->put(route('teacher.course.contents.update', $content), ['title' => 'Renamed', 'txt_content' => 'New lesson text body'])
            ->assertRedirect(route('teacher.course.contents.home', $this->course->url));

        $this->assertDatabaseHas('contents', ['id' => $content->id, 'title' => 'Renamed', 'content' => 'New lesson text body', 'allow_comments' => 'no']);
    }

    public function test_replacing_a_file_removes_the_old_one(): void
    {
        $old = UploadedFile::fake()->create('old.pdf', 10, 'application/pdf')->store('courses/'.$this->course->id, 'content');
        $content = $this->lesson(['type' => 'file', 'extension' => 'pdf', 'file_name' => $old]);

        $this->actingAs($this->teacher)->put(route('teacher.course.contents.update', $content), [
            'title' => 'Slides v2',
            'file' => UploadedFile::fake()->create('new.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        Storage::disk('content')->assertMissing($old);
        Storage::disk('content')->assertExists($content->fresh()->file_name);
    }

    public function test_deleting_content_removes_its_file(): void
    {
        $path = UploadedFile::fake()->create('a.mp4', 10, 'video/mp4')->store('courses/'.$this->course->id, 'content');
        $content = $this->lesson(['type' => 'video', 'extension' => 'mp4', 'file_name' => $path]);

        $this->actingAs($this->teacher)->delete(route('teacher.course.contents.delete', $content))->assertRedirect();

        $this->assertModelMissing($content);
        Storage::disk('content')->assertMissing($path);
    }

    public function test_delete_no_longer_works_with_a_get_request(): void
    {
        $content = $this->lesson();

        $this->actingAs($this->teacher)->get(route('teacher.course.contents.delete', $content))->assertNotFound();

        $this->assertModelExists($content);
    }

    public function test_teacher_can_reorder_content(): void
    {
        $section = $this->lesson(['is_section' => 'yes', 'type' => null, 'title' => 'Part 1']);
        $lesson = $this->lesson();

        $this->actingAs($this->teacher)->post(route('teacher.course.contents.move', [$lesson, 'up']))->assertRedirect();

        $this->assertSame([$section->serial, $lesson->serial], [$lesson->fresh()->serial, $section->fresh()->serial]);
    }

    public function test_lesson_files_are_only_served_to_the_owner_and_subscribers(): void
    {
        $path = UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')->store('courses/'.$this->course->id, 'content');
        $content = $this->lesson(['type' => 'file', 'extension' => 'pdf', 'file_name' => $path]);
        $url = route('course.content.file', ['title' => $this->course->title, 'token' => $content->token]);

        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($this->teacher)->get($url)->assertOk();

        $student = User::factory()->create();
        Subscribers::create(['user_id' => $student->id, 'courses_id' => $this->course->id]);
        $this->actingAs($student)->get($url)->assertOk();
    }

    public function test_students_skip_section_headers_when_moving_through_lessons(): void
    {
        $first = $this->lesson();
        $this->lesson(['is_section' => 'yes', 'type' => null, 'title' => 'Part 2']);
        $second = $this->lesson();

        $this->actingAs($this->teacher)->get(route('course.content.next', ['title' => $this->course->title, 'token' => $first->token]));

        $this->assertDatabaseHas('user_activities', ['user_id' => $this->teacher->id, 'serial' => $second->serial]);
        $this->actingAs($this->teacher)->get(route('course.content', $this->course->title))->assertOk()->assertSee('Part 2');
    }

    public function test_teacher_can_upload_an_intro_video_and_anyone_can_watch_it(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.course.display.update', $this->course->id), [
            'introductory_video' => UploadedFile::fake()->create('intro.mp4', 100, 'video/mp4'),
            'course_information' => 'About this course',
        ])->assertSessionHasNoErrors();

        $course = $this->course->fresh();
        Storage::disk('public')->assertExists($course->introductory_video);
        $this->assertSame('About this course', AboutCourse::firstWhere('course_id', $course->id)->course_information);

        auth()->logout();
        $this->get(route('course.introductory_video', $course->url))->assertOk();
    }

    public function test_other_teachers_cannot_change_course_display_info(): void
    {
        $this->actingAs($this->makeTeacher())
            ->post(route('teacher.course.display.update', $this->course->id), ['course_information' => 'Hijacked'])
            ->assertNotFound();
    }

    private function makeTeacher(): User
    {
        return User::factory()->create()->assignRole('teacher');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function lesson(array $attributes = []): Content
    {
        return Content::create([
            'courses_id' => $this->course->id,
            'title' => 'Lesson '.Str::random(4),
            'type' => 'txt',
            'content' => 'Lesson text',
            ...$attributes,
        ]);
    }
}
