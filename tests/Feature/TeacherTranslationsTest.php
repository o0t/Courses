<?php

namespace Tests\Feature;

use App\Models\AboutCourse;
use App\Models\Certificate;
use App\Models\Content;
use App\Models\Courses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherTranslationsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Courses $course;

    private Content $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('teacher');
        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->course = Courses::factory()->create(['user_id' => $this->teacher->id, 'title' => 'Python Basics', 'url' => 'Python Basics']);
        AboutCourse::create(['course_id' => $this->course->id, 'course_information' => '<p>Learn Python</p>']);
        $this->lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'Variables', 'type' => 'txt', 'content' => '<p>x = 1</p>', 'serial' => 1]);
    }

    public function test_teacher_sees_the_original_next_to_the_arabic_boxes(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('teacher.course.translations', $this->course->url))
            ->assertOk()
            ->assertSee('Python Basics')
            ->assertSee('Variables')
            ->assertSee('name="items['.$this->lesson->id.'][content]"', false);
    }

    public function test_teacher_saves_the_arabic_version_and_students_see_it(): void
    {
        $this->actingAs($this->teacher)->put(route('teacher.course.translations.update', $this->course->url), [
            'course' => ['title' => 'أساسيات بايثون'],
            'about' => ['course_information' => '<p>تعلّم بايثون</p>'],
            'items' => [$this->lesson->id => ['title' => 'المتغيرات', 'content' => '<p>س = 1</p>']],
        ])->assertRedirect(route('teacher.course.translations', $this->course->url));

        $course = $this->course->fresh('AboutCourse');
        $lesson = $this->lesson->fresh();

        $this->assertSame('أساسيات بايثون', $course->translation('title', 'ar'));
        $this->assertSame('Python Basics', $course->original('title'));
        $this->assertSame('<p>تعلّم بايثون</p>', $course->AboutCourse->translation('course_information', 'ar'));
        $this->assertSame('المتغيرات', $lesson->translation('title', 'ar'));
        $this->assertSame('<p>x = 1</p>', $lesson->original('content'));

        $this->withSession(['locale' => 'ar'])->get(route('course.view', $this->course->url))->assertSee('أساسيات بايثون');
    }

    public function test_an_empty_box_removes_the_translation(): void
    {
        $this->lesson->setTranslation('ar', 'title', 'المتغيرات')->save();

        $this->actingAs($this->teacher)->put(route('teacher.course.translations.update', $this->course->url), [
            'items' => [$this->lesson->id => ['title' => '']],
        ]);

        $this->assertNull($this->lesson->fresh()->translation('title', 'ar'));
    }

    public function test_lessons_of_other_courses_are_left_alone(): void
    {
        $other = Content::create(['courses_id' => Courses::factory()->create(['user_id' => User::factory()->create()->id])->id, 'title' => 'Other', 'type' => 'txt']);

        $this->actingAs($this->teacher)->put(route('teacher.course.translations.update', $this->course->url), [
            'items' => [$other->id => ['title' => 'مخترق']],
        ]);

        $this->assertNull($other->fresh()->translation('title', 'ar'));
    }

    public function test_another_teacher_cannot_open_or_save_the_page(): void
    {
        $stranger = User::factory()->create()->assignRole('teacher');

        $this->actingAs($stranger)->get(route('teacher.course.translations', $this->course->url))->assertNotFound();
        $this->actingAs($stranger)->put(route('teacher.course.translations.update', $this->course->url), ['course' => ['title' => 'x']])->assertNotFound();
        $this->assertNull($this->course->fresh()->translation('title', 'ar'));
    }

    public function test_certificate_page_builds_a_pdf_download(): void
    {
        $student = User::factory()->create(['first_name' => 'Sara', 'last_name' => 'Ahmed']);
        $certificate = Certificate::issueFor($student, $this->course);

        $this->get(route('certificates.show', $certificate))
            ->assertOk()
            ->assertSee('data-certificate-pdf=', false)
            ->assertSee('js/certificate-pdf.js', false)
            ->assertSee('Sara Ahmed');
    }
}
