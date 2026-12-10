<?php

namespace App\Http\Controllers\Teacher\Content;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ContentManagementController extends Controller
{
    /**
     * The teacher's list of sections and lessons for one of their courses.
     */
    public function index(string $url): View
    {
        $Course = Courses::with(['content' => fn ($query) => $query->orderBy('serial')])
            ->where('url', $url)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('teacher.course.content.home', compact('Course'));
    }
}
