<?php

namespace Tests\Unit;

use Database\Seeders\ExtraCourses;
use Tests\TestCase;

class ExtraCoursesCatalogTest extends TestCase
{
    public function test_every_course_has_three_sections_of_three_lessons(): void
    {
        foreach (ExtraCourses::catalog() as $course) {
            $this->assertCount(3, $course['sections'], $course['title']);

            foreach ($course['sections'] as $section => $lessons) {
                $this->assertCount(3, $lessons, "{$course['title']} / {$section}");
            }
        }
    }

    public function test_every_course_has_an_image_and_a_code_language(): void
    {
        $languages = ExtraCourses::languages();

        foreach (ExtraCourses::catalog() as $course) {
            $this->assertFileExists(public_path('images/Seeder/'.$course['photo']));
            $this->assertArrayHasKey($course['title'], $languages);
        }
    }

    public function test_titles_are_unique_and_make_working_links(): void
    {
        $titles = array_column(ExtraCourses::catalog(), 'title');

        $this->assertSame($titles, array_unique($titles));

        foreach ($titles as $title) {
            $this->assertDoesNotMatchRegularExpression('#[/\\\\?%]#', $title);
        }
    }

    public function test_every_english_text_has_an_arabic_version(): void
    {
        $arabic = ExtraCourses::arabicCourses();
        $lessons = ExtraCourses::arabicLessons();

        foreach (ExtraCourses::catalog() as $course) {
            $this->assertArrayHasKey($course['title'], $arabic);
            $this->assertCount(count($course['learn']), $arabic[$course['title']]['learn']);
            $this->assertSame(array_keys($course['sections']), array_keys($arabic[$course['title']]['sections']));

            foreach (array_merge(...array_values($course['sections'])) as $lesson) {
                $this->assertMatchesRegularExpression('/\p{Arabic}/u', $lessons[$lesson] ?? '', "{$lesson} has no Arabic title.");
            }
        }
    }

    public function test_paid_courses_have_a_price(): void
    {
        foreach (ExtraCourses::prices() as $title => $price) {
            $this->assertGreaterThan(0, $price, $title);
        }
    }
}
