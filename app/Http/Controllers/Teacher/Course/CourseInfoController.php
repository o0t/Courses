<?php

namespace App\Http\Controllers\Teacher\Course;

use App\Http\Controllers\Controller;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Likes;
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
