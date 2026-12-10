<?php

namespace App\Http\Controllers\Courses;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class SubscribeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Subscribe the signed-in user to a free course and make them a student.
     */
    public function subscribe(string $title): RedirectResponse
    {
        $course = Courses::titled($title)->firstOrFail();
        $user = Auth::user();

        if ($course->isStaff($user)) {
            return redirect()->route('course.content', $title);
        }

        abort_unless($course->isPublished(), 404);

        if ($course->isPaid() && ! $course->hasSubscriber($user)) {
            return redirect()->route('checkout.show', $title);
        }

        $course->enroll($user);

        toast(__('Subscribed successfully'), 'success');

        return redirect()->route('course.content', $title);
    }
}
