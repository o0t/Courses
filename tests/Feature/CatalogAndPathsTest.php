<?php

namespace Tests\Feature;

use App\Models\AboutCourse;
use App\Models\Courses;
use App\Models\LearningPath;
use App\Models\Subscribers;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAndPathsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create()->assignRole('teacher');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function course(string $title, array $attributes = []): Courses
    {
        return Courses::factory()->create(['user_id' => $this->teacher->id, 'title' => $title, 'url' => $title] + $attributes);
    }

    public function test_catalog_filters_by_level_language_and_price(): void
    {
        $this->course('Python Start', ['level' => 'beginner', 'language' => 'Python']);
        $this->course('Python Pro', ['level' => 'professional', 'language' => 'Python', 'subscribers_status' => 'paid']);
        $this->course('PHP Start', ['level' => 'beginner', 'language' => 'PHP']);

        $this->get(route('courses.catalog', ['language' => 'Python']))
            ->assertOk()->assertSee('Python Start')->assertSee('Python Pro')->assertDontSee('PHP Start');

        $this->get(route('courses.catalog', ['level' => 'beginner']))
            ->assertSee('Python Start')->assertSee('PHP Start')->assertDontSee('Python Pro');

        $this->get(route('courses.catalog', ['price' => 'paid']))
            ->assertSee('Python Pro')->assertDontSee('Python Start');

        $this->get(route('courses.catalog', ['q' => 'PHP']))
            ->assertSee('PHP Start')->assertDontSee('Python Start');
    }

    public function test_catalog_hides_unpublished_courses_and_rejects_bad_filters(): void
    {
        $this->course('Secret Draft', ['status' => Courses::STATUS_DRAFT]);

        $this->get(route('courses.catalog'))->assertOk()->assertDontSee('Secret Draft');
        $this->get(route('courses.catalog', ['level' => 'wizard']))->assertSessionHasErrors('level');
    }

    public function test_path_page_lists_courses_in_order_and_marks_joined_ones(): void
    {
        $first = $this->course('Step One');
        $second = $this->course('Step Two');
        $hidden = $this->course('Hidden Step', ['status' => Courses::STATUS_DRAFT]);
        $path = LearningPath::factory()->create(['title' => 'Web Path', 'slug' => 'web-path']);
        $path->courses()->attach([$second->id => ['position' => 1], $first->id => ['position' => 0], $hidden->id => ['position' => 2]]);

        $student = User::factory()->create()->assignRole('student');
        Subscribers::create(['user_id' => $student->id, 'courses_id' => $first->id]);

        $this->get(route('paths.index'))->assertOk()->assertSee('Web Path');
        $this->actingAs($student)->get(route('paths.show', $path))
            ->assertOk()
            ->assertSeeInOrder(['Step One', 'Step Two'])
            ->assertDontSee('Hidden Step')
            ->assertSee(route('course.content', 'Step One'), false);
    }

    public function test_unpublished_path_is_not_found(): void
    {
        $path = LearningPath::factory()->unpublished()->create();

        $this->get(route('paths.show', $path))->assertNotFound();
        $this->get(route('paths.index'))->assertDontSee($path->title);
    }

    public function test_homepage_shows_paths_featured_testimonials_and_faq(): void
    {
        LearningPath::factory()->create(['title' => 'Data Path']);
        Testimonial::factory()->create(['body' => 'Featured quote here']);
        Testimonial::factory()->create(['body' => 'Hidden quote here', 'is_featured' => false]);

        $this->get(route('index'))
            ->assertOk()
            ->assertSee('Data Path')
            ->assertSee('Featured quote here')
            ->assertDontSee('Hidden quote here')
            ->assertSee('Frequently asked questions');
    }

    public function test_teacher_saves_language_and_practical_projects(): void
    {
        $course = $this->course('My Course');
        AboutCourse::create(['course_id' => $course->id]);

        $this->actingAs($this->teacher)->post(route('teacher.course.display.update', $course->id), [
            'practical_projects' => "Todo app | Build a todo list\n\nBlog engine",
        ]);

        $this->assertSame([
            ['title' => 'Todo app', 'description' => 'Build a todo list'],
            ['title' => 'Blog engine', 'description' => ''],
        ], $course->AboutCourse()->first()->practical_projects);

        $this->get(route('course.view', 'My Course'))->assertSee('Practical projects')->assertSee('Todo app');
    }
}
