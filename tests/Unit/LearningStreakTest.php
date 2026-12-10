<?php

namespace Tests\Unit;

use App\Models\Content;
use App\Models\Courses;
use App\Models\LessonCompletion;
use App\Models\User;
use App\Services\LearningProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningStreakTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Courses $course;

    private LearningProgress $progress;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));
        $this->student = User::factory()->create();
        $this->course = Courses::factory()->create(['user_id' => User::factory()->create()->id]);
        $this->progress = new LearningProgress;
    }

    private function studiedDaysAgo(int ...$daysAgo): void
    {
        foreach ($daysAgo as $days) {
            $lesson = Content::create(['courses_id' => $this->course->id, 'title' => 'L'.$days, 'type' => 'txt']);
            LessonCompletion::create([
                'user_id' => $this->student->id, 'content_id' => $lesson->id, 'course_id' => $this->course->id,
                'created_at' => now()->subDays($days),
            ]);
        }
    }

    public function test_no_activity_means_no_streak(): void
    {
        $this->assertSame(0, $this->progress->streak($this->student));
    }

    public function test_consecutive_days_up_to_today_count(): void
    {
        $this->studiedDaysAgo(0, 1, 2);

        $this->assertSame(3, $this->progress->streak($this->student));
    }

    public function test_streak_survives_until_the_end_of_the_next_day(): void
    {
        $this->studiedDaysAgo(1, 2);

        $this->assertSame(2, $this->progress->streak($this->student));
    }

    public function test_a_missed_day_breaks_the_streak(): void
    {
        $this->studiedDaysAgo(0, 2, 3);

        $this->assertSame(1, $this->progress->streak($this->student));
    }

    public function test_streak_is_lost_after_two_days_without_study(): void
    {
        $this->studiedDaysAgo(2, 3, 4);

        $this->assertSame(0, $this->progress->streak($this->student));
    }

    public function test_several_lessons_on_one_day_count_once(): void
    {
        $this->studiedDaysAgo(0, 0, 0);

        $this->assertSame(1, $this->progress->streak($this->student));
    }

    public function test_last_seven_days_marks_study_days(): void
    {
        $this->studiedDaysAgo(0, 3);

        $week = $this->progress->lastSevenDays($this->student);

        $this->assertCount(7, $week);
        $this->assertSame([false, false, false, true, false, false, true], $week->values()->all());
    }

    public function test_course_progress_counts_only_lessons_of_that_course(): void
    {
        $this->studiedDaysAgo(0);
        Content::create(['courses_id' => $this->course->id, 'title' => 'Section', 'is_section' => 'yes']);
        Content::create(['courses_id' => $this->course->id, 'title' => 'Open lesson', 'type' => 'txt']);

        $this->assertSame(['done' => 1, 'total' => 2, 'percent' => 50], $this->progress->courseProgress($this->student, $this->course));
    }
}
