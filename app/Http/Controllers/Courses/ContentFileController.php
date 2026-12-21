<?php

namespace App\Http\Controllers\Courses;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Services\ContentStorage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams lesson files to the course owner and subscribers, and intro videos to anyone.
 */
class ContentFileController extends Controller
{
    public function __construct(private ContentStorage $storage) {}

    public function lesson(string $title, string $token): Response
    {
        $course = Courses::titled($title)->firstOrFail();
        $content = Content::where('courses_id', $course->id)->where('token', $token)->firstOrFail();

        abort_unless($course->canBeLearnedBy(Auth::user()), 403);
        abort_unless($content->hasFile(), 404);

        return $this->storage->lessonResponse($content->file_name);
    }

    public function introVideo(string $url): Response
    {
        $course = Courses::where('url', $url)->firstOrFail();

        abort_unless($course->isVisibleTo(Auth::user()) && filled($course->introductory_video), 404);

        // Videos uploaded before the Laravel 13 move were saved as a bare file name.
        $path = Str::contains($course->introductory_video, '/')
            ? $course->introductory_video
            : 'introductory_video/'.$course->introductory_video;

        return $this->storage->introVideoResponse($path);
    }
}
