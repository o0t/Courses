<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Comments;
use App\Models\Courses;
use App\Models\ProjectSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The review desk for teachers and teaching assistants: student projects and unanswered questions.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $courseIds = $this->staffCourseIds(Auth::user());
        $tab = $request->query('tab') === 'questions' ? 'questions' : 'projects';
        $status = in_array($request->query('status'), ['pending', 'approved', 'changes_requested'], true) ? $request->query('status') : 'pending';

        $submissions = ProjectSubmission::with(['user', 'course', 'reviewer'])
            ->whereIn('course_id', $courseIds)
            ->where('status', $status)
            ->oldest()
            ->paginate(15, ['*'], 'projects_page')
            ->withQueryString();

        $questions = $this->unansweredQuestions($courseIds)
            ->with(['User', 'content.course'])
            ->latest()
            ->paginate(15, ['*'], 'questions_page')
            ->withQueryString();

        $counts = [
            'projects' => ProjectSubmission::whereIn('course_id', $courseIds)->pending()->count(),
            'questions' => $this->unansweredQuestions($courseIds)->count(),
        ];

        return view('teacher.reviews', compact('submissions', 'questions', 'counts', 'tab', 'status'));
    }

    public function review(Request $request, ProjectSubmission $submission): RedirectResponse
    {
        abort_unless($submission->course?->isStaff(Auth::user()), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,changes_requested'],
            'grade' => ['nullable', 'required_if:decision,approved', 'integer', 'between:0,100'],
            'feedback' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        $submission->update([
            'status' => $validated['decision'],
            'grade' => $validated['decision'] === 'approved' ? $validated['grade'] : null,
            'feedback' => $validated['feedback'],
            'reviewer_id' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        toast(__('Review saved'), 'success');

        return back();
    }

    /**
     * Courses the user teaches, assists, or all courses for admins.
     *
     * @return Collection<int, int>
     */
    private function staffCourseIds(User $user): Collection
    {
        if ($user->hasRole('admin')) {
            return Courses::pluck('id');
        }

        return Courses::where('user_id', $user->id)->pluck('id')->merge($user->assistedCourses()->pluck('courses.id'))->unique()->values();
    }

    /**
     * Top-level student questions with no reply from the course staff yet.
     *
     * @param  Collection<int, int>  $courseIds
     * @return Builder<Comments>
     */
    private function unansweredQuestions(Collection $courseIds): Builder
    {
        return Comments::query()
            ->whereNull('parent_id')
            ->whereHas('content', fn (Builder $query) => $query->whereIn('courses_id', $courseIds))
            ->whereDoesntHave('replies', function (Builder $reply): void {
                $reply->whereHas('User', fn (Builder $user) => $user->whereHas('roles', fn (Builder $role) => $role->whereIn('name', ['teacher', 'assistant', 'admin'])));
            })
            ->whereDoesntHave('User.roles', fn (Builder $role) => $role->whereIn('name', ['teacher', 'assistant', 'admin']));
    }
}
