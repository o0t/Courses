<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Courses;
use App\Models\ProjectSubmission;
use App\Models\Subscribers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * "My projects and reviews" and "My certificates" in the student's account.
 */
class SubmissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(): View
    {
        $submissions = ProjectSubmission::with(['course', 'reviewer'])->where('user_id', Auth::id())->latest()->get();

        $courses = Courses::with('AboutCourse')
            ->whereIn('id', Subscribers::where('user_id', Auth::id())->pluck('courses_id'))
            ->published()
            ->orderBy('title')
            ->get();

        return view('account.projects', compact('submissions', 'courses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'repository_url' => ['required', 'url:http,https', 'max:500'],
            'demo_url' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $course = Courses::findOrFail($validated['course_id']);
        abort_unless($course->hasSubscriber(Auth::user()) && $course->isPublished(), 403);

        ProjectSubmission::create($validated + ['user_id' => Auth::id(), 'status' => ProjectSubmission::STATUS_PENDING]);

        toast(__('Project sent for review'), 'success');

        return redirect()->route('account.projects');
    }

    /**
     * Send a project back for another review after making the requested changes.
     */
    public function resubmit(Request $request, ProjectSubmission $submission): RedirectResponse
    {
        abort_unless($submission->user_id === Auth::id(), 403);
        abort_unless($submission->status === ProjectSubmission::STATUS_CHANGES, 422);

        $validated = $request->validate([
            'repository_url' => ['required', 'url:http,https', 'max:500'],
            'demo_url' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $submission->update($validated + ['status' => ProjectSubmission::STATUS_PENDING]);

        toast(__('Project sent for review'), 'success');

        return back();
    }

    public function certificates(): View
    {
        $certificates = Certificate::with(['course.User'])->where('user_id', Auth::id())->latest('issued_at')->get();

        return view('account.certificates', compact('certificates'));
    }
}
