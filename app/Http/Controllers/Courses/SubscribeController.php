<?php

namespace App\Http\Controllers\Courses;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\user_activities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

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
        $course = Courses::where('title', $title)->firstOrFail();
        $user = Auth::user();

        if ($course->isStaff($user)) {
            return redirect()->route('course.content', $title);
        }

        abort_unless($course->isPublished(), 404);

        if ($course->subscribers_status === 'paid') {
            toast(__('This course is not open for subscription yet.'), 'error');

            return back();
        }

        DB::transaction(function () use ($course, $user): void {
            $subscriber = Subscribers::firstOrCreate(['user_id' => $user->id, 'courses_id' => $course->id]);

            if ($subscriber->wasRecentlyCreated) {
                $course->increment('subscribers');
                user_activities::create(['user_id' => $user->id, 'courses_id' => $course->id]);
            }

            if (! $user->hasRole('student') && Role::where('name', 'student')->exists()) {
                $user->assignRole('student');
            }
        });

        toast(__('Subscribed successfully'), 'success');

        return redirect()->route('course.content', $title);
    }
}
