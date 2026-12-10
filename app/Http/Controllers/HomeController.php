<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Courses;
use App\Models\LessonCompletion;
use App\Models\Subscribers;
use App\Models\user_activities;
use App\Services\LearningProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The signed-in student's home: where to continue, overall progress and the daily streak.
 */
class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(LearningProgress $progress): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->hasAnyRole(['teacher', 'assistant', 'admin']) && ! Subscribers::where('user_id', $user->id)->exists()) {
            return redirect()->to($user->dashboardUrl());
        }

        $courses = Courses::with(['tags', 'User'])
            ->whereIn('id', Subscribers::where('user_id', $user->id)->pluck('courses_id'))
            ->get();

        $progressByCourse = $progress->progressFor($user, $courses);

        $lastActivity = user_activities::where('user_id', $user->id)->whereIn('courses_id', $courses->pluck('id'))->latest('id')->first();
        $continueCourse = $lastActivity ? $courses->firstWhere('id', $lastActivity->courses_id) : $courses->first();
        $continueLesson = $continueCourse
            ? Content::lessons()->where('courses_id', $continueCourse->id)
                ->when($lastActivity?->courses_id === $continueCourse->id, fn ($query) => $query->where('serial', $lastActivity->serial))
                ->orderBy('serial')
                ->first()
            : null;

        $totalLessons = $progressByCourse->sum('total');
        $doneLessons = $progressByCourse->sum('done');

        $stats = [
            'overall' => $totalLessons === 0 ? 0 : (int) round($doneLessons / $totalLessons * 100),
            'done' => $doneLessons,
            'total' => $totalLessons,
            'finishedCourses' => $progressByCourse->where('percent', 100)->count(),
            'streak' => $progress->streak($user),
            'thisWeek' => LessonCompletion::where('user_id', $user->id)->where('created_at', '>=', now()->startOfWeek())->count(),
        ];

        $week = $progress->lastSevenDays($user);

        $recentCompletions = LessonCompletion::with(['content', 'course'])->where('user_id', $user->id)->latest()->limit(5)->get();

        $suggested = Courses::published()->with(['tags', 'User'])
            ->whereNotIn('id', $courses->pluck('id'))
            ->orderByDesc('subscribers')
            ->limit(4)
            ->get();

        return view('student.home', compact('courses', 'progressByCourse', 'continueCourse', 'continueLesson', 'stats', 'week', 'recentCompletions', 'suggested'));
    }
}
