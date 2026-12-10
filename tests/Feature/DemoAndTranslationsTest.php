<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Tags\Tag;
use Tests\TestCase;

class DemoAndTranslationsTest extends TestCase
{
    use RefreshDatabase;

    private function courseWithArabicTitle(): Courses
    {
        $teacher = User::factory()->create()->assignRole('teacher');
        $course = Courses::factory()->create(['user_id' => $teacher->id, 'title' => 'HTML Basics', 'url' => 'html-basics']);
        $course->setTranslations('ar', ['title' => 'أساسيات HTML'])->save();

        return $course;
    }

    public function test_text_follows_the_site_language_and_falls_back_to_english(): void
    {
        $course = $this->courseWithArabicTitle()->fresh();

        app()->setLocale('en');
        $this->assertSame('HTML Basics', $course->title);

        app()->setLocale('ar');
        $this->assertSame('أساسيات HTML', $course->title);
        $this->assertSame('HTML Basics', $course->original('title'));

        $course->setTranslation('ar', 'title', '')->save();
        $this->assertSame('HTML Basics', $course->fresh()->title);
    }

    public function test_editing_in_arabic_updates_the_arabic_text_and_keeps_the_english_one(): void
    {
        $course = $this->courseWithArabicTitle()->fresh();

        app()->setLocale('ar');
        $course->update(['title' => 'أساسيات HTML المحدّثة']);

        $course->refresh();
        $this->assertSame('أساسيات HTML المحدّثة', $course->title);
        $this->assertSame('HTML Basics', $course->original('title'));
    }

    public function test_editing_text_without_a_translation_changes_the_original_column(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');
        $course = Courses::factory()->create(['user_id' => $teacher->id, 'title' => 'Old']);

        app()->setLocale('ar');
        $course->update(['title' => 'New']);

        $this->assertSame('New', $course->fresh()->original('title'));
    }

    public function test_course_links_work_with_the_arabic_title(): void
    {
        $course = $this->courseWithArabicTitle();
        $student = User::factory()->create()->assignRole('student');
        Subscribers::create(['user_id' => $student->id, 'courses_id' => $course->id]);
        Content::create(['courses_id' => $course->id, 'title' => 'Intro', 'type' => 'txt', 'content' => '<p>Hi</p>']);

        $this->assertSame($course->id, Courses::titled('أساسيات HTML')->value('id'));
        $this->assertSame($course->id, Courses::titled('HTML Basics')->value('id'));

        $this->actingAs($student)->withSession(['locale' => 'ar'])
            ->get(route('course.content', 'أساسيات HTML'))
            ->assertOk()
            ->assertSee('أساسيات HTML');
    }

    public function test_catalog_search_finds_courses_by_their_arabic_title(): void
    {
        $this->courseWithArabicTitle();

        $this->get(route('courses.catalog', ['q' => 'أساسيات']))->assertOk()->assertSee('HTML Basics');
    }

    public function test_demo_page_replaces_the_login_form_while_demo_mode_is_on(): void
    {
        config(['app.demo_accounts' => true]);

        $this->get(route('login'))->assertOk()
            ->assertSee(route('demo.login', 'student'))
            ->assertSee(route('demo.login', 'admin'))
            ->assertDontSee('name="password"', false);

        $this->post(route('login'), ['email_username' => 'x', 'password' => 'y'])->assertNotFound();
    }

    public function test_demo_button_signs_in_and_keeps_the_chosen_language(): void
    {
        config(['app.demo_accounts' => true]);
        $student = User::factory()->create(['email' => 'student@student.com'])->assignRole('student');

        $this->withSession(['locale' => 'ar'])->post(route('demo.login', 'student'))->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($student);
        $this->assertSame('ar', session('locale'));
    }

    public function test_signing_out_keeps_the_chosen_language(): void
    {
        $student = User::factory()->create()->assignRole('student');

        $this->actingAs($student)->withSession(['locale' => 'ar'])->post(route('logout'))->assertRedirect();

        $this->assertGuest();
        $this->assertSame('ar', session('locale'));
    }

    public function test_demo_login_is_closed_when_demo_mode_is_off_and_for_unknown_accounts(): void
    {
        User::factory()->create(['email' => 'student@student.com'])->assignRole('student');

        config(['app.demo_accounts' => false]);
        $this->post(route('demo.login', 'student'))->assertNotFound();

        config(['app.demo_accounts' => true]);
        $this->post(route('demo.login', 'root'))->assertNotFound();
        $this->assertGuest();
    }

    public function test_suspended_demo_account_cannot_sign_in(): void
    {
        config(['app.demo_accounts' => true]);
        User::factory()->create(['email' => 'test@test.com', 'suspended_at' => now()])->assignRole('teacher');

        $this->post(route('demo.login', 'teacher'))->assertForbidden();
        $this->assertGuest();
    }

    public function test_category_page_opens_with_its_arabic_name(): void
    {
        $tag = Tag::findOrCreate('Web development');
        $tag->setTranslation('name', 'ar', 'تطوير الويب')->save();

        $this->get(route('category', 'Web development'))->assertOk();
        $this->withSession(['locale' => 'ar'])->get(route('category', 'تطوير الويب'))->assertOk()->assertSee('تطوير الويب');
        $this->get(route('category', 'Unknown'))->assertNotFound();
    }

    public function test_course_titles_cannot_contain_characters_that_break_links(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        $this->actingAs($teacher)->post(route('teacher.course.create'), ['course-title' => 'Docker and CI/CD'])
            ->assertSessionHasErrors('course-title');
        $this->assertDatabaseMissing('courses', ['title' => 'Docker and CI/CD']);
    }

    public function test_registration_is_switched_off(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'new@example.com'])->assertStatus(404);
    }
}
