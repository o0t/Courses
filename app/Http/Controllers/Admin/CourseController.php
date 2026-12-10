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
        $status = $request->query('status');

        $courses = Courses::with('User')
            ->withCount('Subscribers')
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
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
}
