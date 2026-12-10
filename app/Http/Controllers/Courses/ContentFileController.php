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
        $course = Courses::where('title', $title)->firstOrFail();
        $content = Content::where('courses_id', $course->id)->where('token', $token)->firstOrFail();

        $canView = $course->user_id === Auth::id()
            || Subscribers::where('user_id', Auth::id())->where('courses_id', $course->id)->exists();

        abort_unless($canView, 403);
        abort_unless($content->hasFile(), 404);

        return $this->storage->lessonResponse($content->file_name);
    }

    public function introVideo(string $url): Response
    {
        $course = Courses::where('url', $url)->firstOrFail();

        abort_unless(filled($course->introductory_video), 404);

        // Videos uploaded before the Laravel 13 move were saved as a bare file name.
        $path = Str::contains($course->introductory_video, '/')
            ? $course->introductory_video
            : 'introductory_video/'.$course->introductory_video;

        return $this->storage->introVideoResponse($path);
    }
}
