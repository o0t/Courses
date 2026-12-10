<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Content;
use App\Models\Courses;
use App\Models\LessonCompletion;
use App\Models\User;
use App\Models\user_activities;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Lesson completion, course progress and the daily learning streak of a student.
 */
class LearningProgress
{
    /**
     * Record a finished lesson. Finishing the last lesson of a course issues its certificate.
     */
    public function complete(User $user, Content $lesson): LessonCompletion
    {
        $completion = LessonCompletion::firstOrCreate(
            ['user_id' => $user->id, 'content_id' => $lesson->id],
            ['course_id' => $lesson->courses_id],
        );

        $course = $lesson->course;

        if ($completion->wasRecentlyCreated && $course && $course->hasSubscriber($user) && $this->courseProgress($user, $course)['percent'] === 100) {
            Certificate::issueFor($user, $course);
        }

        return $completion;
    }

    public function uncomplete(User $user, Content $lesson): void
    {
        LessonCompletion::where('user_id', $user->id)->where('content_id', $lesson->id)->delete();
    }

    /**
     * IDs of the lessons the user finished in one course.
     *
     * @return Collection<int, int>
     */
    public function completedLessonIds(User $user, Courses $course): Collection
    {
        return LessonCompletion::where('user_id', $user->id)->where('course_id', $course->id)->pluck('content_id');
    }

    /**
     * @return array{done: int, total: int, percent: int}
     */
    public function courseProgress(User $user, Courses $course): array
    {
        $lessonIds = Content::where('courses_id', $course->id)->lessons()->pluck('id');
        $done = LessonCompletion::where('user_id', $user->id)->whereIn('content_id', $lessonIds)->count();

        return [
            'done' => $done,
            'total' => $lessonIds->count(),
            'percent' => $lessonIds->isEmpty() ? 0 : (int) round($done / $lessonIds->count() * 100),
        ];
    }

    /**
     * Progress for many courses with two queries, keyed by course id.
     *
     * @param  Collection<int, Courses>  $courses
     * @return Collection<int, array{done: int, total: int, percent: int}>
     */
    public function progressFor(User $user, Collection $courses): Collection
    {
        $courseIds = $courses->pluck('id');

        $totals = Content::whereIn('courses_id', $courseIds)->lessons()
            ->selectRaw('courses_id, count(*) as total')->groupBy('courses_id')->pluck('total', 'courses_id');

        $done = LessonCompletion::where('user_id', $user->id)->whereIn('course_id', $courseIds)
            ->selectRaw('course_id, count(*) as done')->groupBy('course_id')->pluck('done', 'course_id');

        return $courseIds->mapWithKeys(function (int $courseId) use ($totals, $done): array {
            $total = (int) ($totals[$courseId] ?? 0);
            $finished = min((int) ($done[$courseId] ?? 0), $total);

            return [$courseId => [
                'done' => $finished,
                'total' => $total,
                'percent' => $total === 0 ? 0 : (int) round($finished / $total * 100),
            ]];
        });
    }

    /**
     * Days the user studied: opened or finished a lesson.
     *
     * @return Collection<int, string> dates as Y-m-d, newest first
     */
    public function activeDays(User $user, int $days = 365): Collection
    {
        $since = now()->subDays($days)->startOfDay();

        return LessonCompletion::where('user_id', $user->id)->where('created_at', '>=', $since)->pluck('created_at')
            ->merge(user_activities::where('user_id', $user->id)->where('created_at', '>=', $since)->pluck('created_at'))
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->unique()
            ->sortDesc()
            ->values();
    }

    /**
     * Consecutive days of study up to today. A streak survives until the end of the day after the last study day.
     */
    public function streak(User $user): int
    {
        $days = $this->activeDays($user)->flip();
        $day = now()->startOfDay();

        if (! $days->has($day->toDateString())) {
            $day->subDay();
        }

        $streak = 0;

        while ($days->has($day->toDateString())) {
            $streak++;
            $day->subDay();
        }

        return $streak;
    }

    /**
     * Whether the user studied on each of the last seven days, oldest first.
     *
     * @return Collection<string, bool>
     */
    public function lastSevenDays(User $user): Collection
    {
        $days = $this->activeDays($user, 7)->flip();

        return collect(range(6, 0))->mapWithKeys(function (int $daysAgo) use ($days): array {
            $date = now()->subDays($daysAgo)->toDateString();

            return [$date => $days->has($date)];
        });
    }
}
