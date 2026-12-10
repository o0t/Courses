<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    /**
     * The values of the courses.status column.
     */
    public const STATUSES = ['waiting', 'private', 'general', 'customized', 'closed'];

    public function index(Request $request): View
    {
        $status = $request->query('status', Courses::where('status', Courses::STATUS_IN_REVIEW)->exists() ? Courses::STATUS_IN_REVIEW : null);

        $courses = Courses::with('User')
            ->withCount('Subscribers')
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->orderByRaw('submitted_at is null')
            ->orderByDesc('submitted_at')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statuses = self::STATUSES;

        return view('admin.courses', compact('courses', 'statuses', 'status'));
    }

    public function updateStatus(Request $request, Courses $course): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]]);

        $course->update(['status' => $validated['status']]);

        toast(__('Course status updated'), 'success');

        return back();
    }

    public function approve(Courses $course): RedirectResponse
    {
        $course->update(['status' => Courses::STATUS_PUBLISHED, 'review_note' => null]);

        toast(__('The course is now published.'), 'success');

        return back();
    }

    /**
     * Send the course back to the teacher as a draft, with the reason.
     */
    public function reject(Request $request, Courses $course): RedirectResponse
    {
        $validated = $request->validate(['review_note' => ['required', 'string', 'min:5', 'max:2000']]);

        $course->update(['status' => Courses::STATUS_DRAFT, 'review_note' => $validated['review_note']]);

        toast(__('The course was sent back to the teacher.'), 'success');

        return back();
    }
}
