<?php

namespace App\Http\Controllers\Courses;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Models\Subscribers;
use Illuminate\Support\Facades\Auth;
use Spatie\Tags\Tag;

class ViewCoursesController extends Controller
{
    public function index($title)
    {

        $course = Courses::where('url', $title)->first();

        if (! $course) {
            return back();
        }

        $categories = Tag::get();

        if (Auth::check()) {

            $check = Subscribers::where('user_id', Auth::user()->id)->where('courses_id', $course->id)->exists();

            $btn_subscriber = $check;

        } else {

            $btn_subscriber = null;
        }

        $extension = $course->introductory_video ? strtolower(pathinfo($course->introductory_video, PATHINFO_EXTENSION)) : null;

        return view('course.home', compact('categories', 'course', 'btn_subscriber', 'extension'));

    }
}
