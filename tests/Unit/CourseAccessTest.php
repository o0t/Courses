<?php

namespace Tests\Unit;

use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The access rules on the Courses model: who may see a course page and who may open its lessons.
 */
class CourseAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create()->assignRole('teacher');
    }

    private function courseWithStatus(string $status): Courses
    {
        return Courses::factory()->create(['user_id' => $this->teacher->id, 'status' => $status]);
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function statuses(): array
    {
        return [
            'draft' => [Courses::STATUS_DRAFT, false],
            'in review' => [Courses::STATUS_IN_REVIEW, false],
            'published' => [Courses::STATUS_PUBLISHED, true],
            'closed' => [Courses::STATUS_CLOSED, false],
        ];
    }

    #[DataProvider('statuses')]
    public function test_only_published_courses_are_public(string $status, bool $isPublic): void
    {
        $course = $this->courseWithStatus($status);

        $this->assertSame($isPublic, $course->isPublished());
        $this->assertSame($isPublic, $course->isVisibleTo(null));
        $this->assertSame($isPublic, Courses::published()->whereKey($course->id)->exists());
    }

    public function test_guests_can_never_open_lessons(): void
    {
        $this->assertFalse($this->courseWithStatus(Courses::STATUS_PUBLISHED)->canBeLearnedBy(null));
    }

    public function test_owner_is_recognised_only_for_their_own_course(): void
    {
        $course = $this->courseWithStatus(Courses::STATUS_DRAFT);
        $otherTeacher = User::factory()->create()->assignRole('teacher');

        $this->assertTrue($course->isOwnedBy($this->teacher));
        $this->assertFalse($course->isOwnedBy($otherTeacher));
        $this->assertFalse($course->isOwnedBy(null));
        $this->assertTrue($course->canBeLearnedBy($this->teacher));
        $this->assertFalse($course->canBeLearnedBy($otherTeacher));
    }

    public function test_admin_is_staff_of_every_course(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $course = $this->courseWithStatus(Courses::STATUS_IN_REVIEW);

        $this->assertTrue($course->isStaff($admin));
        $this->assertTrue($course->isVisibleTo($admin));
        $this->assertTrue($course->canBeLearnedBy($admin));
    }

    public function test_assistant_is_staff_only_of_the_assigned_course(): void
    {
        $assistant = User::factory()->create()->assignRole('assistant');
        $assigned = $this->courseWithStatus(Courses::STATUS_DRAFT);
        $other = $this->courseWithStatus(Courses::STATUS_DRAFT);
        $assigned->assistants()->attach($assistant->id);

        $this->assertTrue($assigned->hasAssistant($assistant));
        $this->assertTrue($assigned->canBeLearnedBy($assistant));
        $this->assertFalse($other->hasAssistant($assistant));
        $this->assertFalse($other->canBeLearnedBy($assistant));
    }

    public function test_subscriber_learns_only_while_the_course_is_published(): void
    {
        $student = User::factory()->create()->assignRole('student');
        $course = $this->courseWithStatus(Courses::STATUS_PUBLISHED);
        Subscribers::create(['user_id' => $student->id, 'courses_id' => $course->id]);

        $this->assertTrue($course->hasSubscriber($student));
        $this->assertTrue($course->canBeLearnedBy($student));
        $this->assertFalse($course->isStaff($student));

        $course->update(['status' => Courses::STATUS_CLOSED]);

        $this->assertFalse($course->canBeLearnedBy($student));
        $this->assertTrue($course->isVisibleTo($student), 'Existing subscribers still see the course page.');
    }

    public function test_non_subscriber_cannot_open_lessons(): void
    {
        $student = User::factory()->create()->assignRole('student');
        $course = $this->courseWithStatus(Courses::STATUS_PUBLISHED);

        $this->assertFalse($course->hasSubscriber($student));
        $this->assertFalse($course->canBeLearnedBy($student));
        $this->assertTrue($course->isVisibleTo($student));
    }
}
