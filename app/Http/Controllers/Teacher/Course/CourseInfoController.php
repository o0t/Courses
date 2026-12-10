<?php

namespace App\Http\Controllers\Teacher\Course;

use App\Http\Controllers\Controller;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\LessonCompletion;
use App\Models\Likes;
use App\Models\QuizAttempt;
use App\Models\Subscribers;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Tags\Tag;

class CourseInfoController extends Controller
{
    public function index()
    {
        $Courses = Courses::where('user_id', Auth::user()->id)->get();

        return view('teacher.course.home', compact('Courses'));
    }

    public function CourseInfoPage(string $url): View
    {
        $Course = Courses::where('url', $url)->where('user_id', Auth::id())->firstOrFail();

        $lessons = Content::where('courses_id', $Course->id)->lessons()->get();
        $lessonIds = $lessons->pluck('id');

        $stats = [
            ['label' => 'Students', 'value' => Subscribers::where('courses_id', $Course->id)->count(), 'icon' => 'bx-group', 'color' => 'green'],
            ['label' => 'Views', 'value' => $Course->views, 'icon' => 'bx-show', 'color' => 'blue'],
            ['label' => 'Comments', 'value' => Comments::whereIn('content_id', $lessonIds)->count(), 'icon' => 'bx-message-dots', 'color' => 'purple'],
            ['label' => 'Likes', 'value' => Likes::whereIn('content_id', $lessonIds)->count(), 'icon' => 'bx-heart', 'color' => 'red'],
        ];

        $weeks = collect(range(7, 0))->map(fn (int $weeksAgo) => now()->startOfWeek()->subWeeks($weeksAgo));
        $signups = $weeks->map(fn ($start) => Subscribers::where('courses_id', $Course->id)
            ->whereBetween('created_at', [$start, $start->copy()->endOfWeek()])
            ->count());

        $chart = [
            'labels' => $weeks->map(fn ($start) => $start->format('M j'))->all(),
            'values' => $signups->all(),
        ];

        $topLessons = $lessons->sortByDesc('views')->take(5);

        $recentStudents = Subscribers::with('User')->where('courses_id', $Course->id)->latest()->limit(6)->get();

        return view('teacher.course.course_info', compact('Course', 'stats', 'chart', 'topLessons', 'recentStudents'));
    }

    /**
     * Where students stop: how many finish each lesson in order, and how they score on each quiz.
     */
    public function analytics(string $url): View
    {
        $Course = Courses::where('url', $url)->where('user_id', Auth::id())->firstOrFail();

        $students = Subscribers::where('courses_id', $Course->id)->count();
        $lessons = Content::where('courses_id', $Course->id)->lessons()->orderBy('serial')->get();

        $completions = LessonCompletion::where('course_id', $Course->id)
            ->selectRaw('content_id, count(*) as total')
            ->groupBy('content_id')
            ->pluck('total', 'content_id');

        $quizzes = QuizAttempt::whereIn('content_id', $lessons->where('type', 'quiz')->pluck('id'))
            ->selectRaw('content_id, count(*) as attempts, count(distinct user_id) as students, avg(score * 100 / nullif(total, 0)) as average')
            ->groupBy('content_id')
            ->get()
            ->keyBy('content_id');

        $previous = null;
        $rows = $lessons->map(function (Content $lesson) use ($students, $completions, $quizzes, &$previous) {
            $finished = (int) ($completions[$lesson->id] ?? 0);
            $row = (object) [
                'lesson' => $lesson,
                'finished' => $finished,
                'percent' => $students > 0 ? (int) round($finished * 100 / $students) : 0,
                'dropped' => $previous !== null ? max(0, $previous - $finished) : 0,
                'quiz' => $quizzes[$lesson->id] ?? null,
            ];
            $previous = $finished;

            return $row;
        });

        $biggestDrop = $rows->where('dropped', '>', 0)->sortByDesc('dropped')->first();
        $finishedCourse = $lessons->isEmpty() ? 0 : LessonCompletion::where('course_id', $Course->id)
            ->whereIn('content_id', $lessons->pluck('id'))
            ->selectRaw('user_id')
            ->groupBy('user_id')
            ->havingRaw('count(distinct content_id) >= ?', [$lessons->count()])
            ->get()
            ->count();

        return view('teacher.course.analytics', compact('Course', 'students', 'rows', 'biggestDrop', 'finishedCourse'));
    }

    public function CourseSettings($url)
    {

        $Course = Courses::where('url', $url)->where('user_id', Auth::user()->id)->first();

        if (! $Course) {
            return back();
        }

        $categories = Tag::get();

        return view('teacher.course._course-settings', compact('Course', 'categories'));

    }

    public function StudentInteraction($url)
    {

        // Retrieve the course based on the URL and the authenticated user
        // $course = Courses::where('url', $url)
        //                 ->where('user_id', Auth::user()->id)
        //                 ->first();

        // // Check if the course exists
        // if (!$course) {
        //     return response()->json(['error' => 'Course not found.'], 404);
        // }

        // // Retrieve contents related to the course
        // $contents = $course->content;

        // // Check if there are contents
        // if ($contents->isEmpty()) {
        //     return response()->json(['error' => 'No contents found for this course.'], 404);
        // }

        // // Initialize an array to hold content IDs
        // $contentIds = [];

        // // Loop through each content to get their IDs
        // foreach ($contents as $content) {
        //     $contentIds[] = $content->id; // Collecting all content IDs
        // }

        // // Retrieve likes for all content IDs
        // $likes = Likes::whereIn('content_id', $contentIds)->get();

    }
}
