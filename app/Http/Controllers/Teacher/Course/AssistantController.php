<?php

namespace App\Http\Controllers\Teacher\Course;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A teacher adds or removes the teaching assistants of one of their courses.
 * Assistants can open the lessons, answer questions and review projects, but not edit the curriculum.
 */
class AssistantController extends Controller
{
    public function store(Request $request, string $url): RedirectResponse
    {
        $course = $this->ownedCourse($url);

        $validated = $request->validate(['email' => ['required', 'email', 'exists:users,email']], [
            'email.exists' => __('No account uses this email address.'),
        ]);

        $assistant = User::where('email', $validated['email'])->firstOrFail();

        if ($assistant->is(Auth::user())) {
            toast(__('You are already the teacher of this course.'), 'error');

            return back();
        }

        if ($assistant->suspended_at) {
            toast(__('This account is suspended.'), 'error');

            return back();
        }

        $course->assistants()->syncWithoutDetaching([$assistant->id]);

        if (! $assistant->hasRole('assistant')) {
            $assistant->assignRole('assistant');
        }

        toast(__('Teaching assistant added'), 'success');

        return back();
    }

    public function destroy(string $url, User $user): RedirectResponse
    {
        $course = $this->ownedCourse($url);
        $course->assistants()->detach($user->id);

        if (! $user->assistedCourses()->exists()) {
            $user->removeRole('assistant');
        }

        toast(__('Teaching assistant removed'), 'success');

        return back();
    }

    private function ownedCourse(string $url): Courses
    {
        return Courses::where('url', $url)->where('user_id', Auth::id())->firstOrFail();
    }
}
