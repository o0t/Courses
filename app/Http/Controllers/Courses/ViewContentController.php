<?php

namespace App\Http\Controllers\Courses;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Courses;
use App\Models\QuizAttempt;
use App\Models\user_activities;
use App\Services\LearningProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Tags\Tag;

class ViewContentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(string $title, LearningProgress $progress): View|RedirectResponse
    {

        $course = Courses::titled($title)->firstOrFail();

        if (! $course->canBeLearnedBy(Auth::user())) {
            return redirect()->route('course.view', ['title' => $course->url]);
        }

        $categories = Tag::get();

        $contents = Content::where('courses_id', $course->id)->orderBy('serial')->get();

        $lastActivity = user_activities::where('user_id', Auth::id())->where('courses_id', $course->id)->latest('id')->first();

        $lessons = $contents->reject(fn (Content $item) => $item->isSection());

        $content = ($lastActivity ? $lessons->firstWhere('serial', $lastActivity->serial) : null) ?? $lessons->first();

        $completedIds = $progress->completedLessonIds(Auth::user(), $course);
        $lastAttempt = $content?->isQuiz()
            ? QuizAttempt::where('user_id', Auth::id())->where('content_id', $content->id)->latest('id')->first()
            : null;

        return view('course.course-content', compact('course', 'categories', 'contents', 'content', 'completedIds', 'lastAttempt'));

    }

    public function Get_Content_From_Token($title, $token)
    {
        [$course, $content] = $this->findCourseContent($title, $token);

        $this->recordPosition($course, $content->serial);

        session()->reflash();

        return redirect()->route('course.content', compact('title'));
    }

    public function NextPage($title, $token)
    {
        [$course, $content] = $this->findCourseContent($title, $token);

        // Moving on counts as finishing a video, text or file lesson.
        if (! $content->isQuiz() && ! $content->isExercise() && ! $content->isSection() && $course->hasSubscriber(Auth::user())) {
            app(LearningProgress::class)->complete(Auth::user(), $content);
        }

        $next = Content::lessons()->where('courses_id', $course->id)->where('serial', '>', $content->serial)->orderBy('serial')->first();

        if ($next) {
            $this->recordPosition($course, $next->serial);
        }

        session()->reflash();

        return redirect()->route('course.content', compact('title'));
    }

    public function PreviousPage($title, $token)
    {
        [$course, $content] = $this->findCourseContent($title, $token);

        $previous = Content::lessons()->where('courses_id', $course->id)->where('serial', '<', $content->serial)->orderByDesc('serial')->first();

        if ($previous) {
            $this->recordPosition($course, $previous->serial);
        }

        session()->reflash();

        return redirect()->route('course.content', compact('title'));
    }

    /**
     * @return array{0: Courses, 1: Content}
     */
    private function findCourseContent(string $title, string $token): array
    {
        $course = Courses::titled($title)->firstOrFail();
        abort_unless($course->canBeLearnedBy(Auth::user()), 403);
        $content = Content::lessons()->where('courses_id', $course->id)->where('token', $token)->firstOrFail();

        return [$course, $content];
    }

    private function recordPosition(Courses $course, int $serial): void
    {
        user_activities::create([
            'user_id' => Auth::id(),
            'courses_id' => $course->id,
            'serial' => $serial,
        ]);
    }
}
