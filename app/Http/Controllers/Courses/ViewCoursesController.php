<?php

namespace App\Http\Controllers\Courses;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Tags\Tag;

class ViewCoursesController extends Controller
{
    public function index(string $title): View
    {
        $course = Courses::with(['User', 'tags', 'AboutCourse'])->where('url', $title)->firstOrFail();
        $course->increment('views');

        $categories = Tag::get();

        $btn_subscriber = Auth::check() && (
            $course->user_id === Auth::id()
            || Subscribers::where('user_id', Auth::id())->where('courses_id', $course->id)->exists()
        );

        $extension = $course->introductory_video ? strtolower(pathinfo($course->introductory_video, PATHINFO_EXTENSION)) : null;

        $outline = $this->outline($course);

        return view('course.home', compact('categories', 'course', 'btn_subscriber', 'extension', 'outline'));
    }

    /**
     * Group the course lessons under their sections, in order.
     *
     * @return Collection<int, array{section: ?string, lessons: Collection<int, Content>}>
     */
    private function outline(Courses $course): Collection
    {
        $outline = collect();
        $current = ['section' => null, 'lessons' => collect()];

        foreach (Content::where('courses_id', $course->id)->orderBy('serial')->get() as $item) {
            if ($item->isSection()) {
                if ($current['section'] !== null || $current['lessons']->isNotEmpty()) {
                    $outline->push($current);
                }
                $current = ['section' => $item->title, 'lessons' => collect()];
            } else {
                $current['lessons']->push($item);
            }
        }

        if ($current['section'] !== null || $current['lessons']->isNotEmpty()) {
            $outline->push($current);
        }

        return $outline;
    }
}
