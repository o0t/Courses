<?php

namespace App\Http\Controllers\Teacher\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContentRequest;
use App\Http\Requests\UpdateContentRequest;
use App\Models\Content;
use App\Models\Courses;
use App\Services\ContentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Lets a teacher add, edit, reorder and delete the lessons and sections of their own courses.
 */
class ContentController extends Controller
{
    public function __construct(private ContentStorage $storage) {}

    public function store(StoreContentRequest $request, string $url): RedirectResponse
    {
        $course = Courses::where('url', $url)->where('user_id', Auth::id())->firstOrFail();
        $allowComments = $request->boolean('allow_comments') ? 'yes' : 'no';

        $attributes = match ($request->input('content_type')) {
            'section' => [
                'is_section' => 'yes',
                'title' => $request->input('title_section'),
                'url' => $request->input('title_section'),
            ],
            'writing' => [
                'type' => 'txt',
                'title' => $request->input('title'),
                'content' => $request->input('txt_content'),
                'url' => $course->url.'/'.$request->input('title'),
                'allow_comments' => $allowComments,
            ],
            'upload' => [
                'type' => $request->isVideo() ? 'video' : 'file',
                'title' => $request->input('title'),
                'description' => $request->input('description'),
                'file_name' => $this->storage->storeLessonFile($request->file('file'), $course->id),
                'extension' => strtolower($request->file('file')->getClientOriginalExtension()),
                'url' => $course->url.'/'.$request->input('title'),
                'allow_comments' => $allowComments,
            ],
        };

        $course->content()->create(['courses_id' => $course->id, 'status' => 'general', ...$attributes]);
        $course->refreshLessonCounts();

        toast($request->input('content_type') === 'section'
            ? __('The section was created successfully')
            : __('Content uploaded successfully'), 'success');

        return back();
    }

    public function edit(Content $content): View
    {
        $this->authorizeOwner($content);

        $Content = $content;
        $Course = $content->course;

        return view('teacher.course.content.edit', compact('Content', 'Course'));
    }

    public function update(UpdateContentRequest $request, Content $content): RedirectResponse
    {
        $this->authorizeOwner($content);

        $attributes = ['title' => $request->input('title')];

        if (! $content->isSection()) {
            $attributes['allow_comments'] = $request->boolean('allow_comments') ? 'yes' : 'no';
            $attributes['url'] = $content->course->url.'/'.$request->input('title');
        }

        if ($content->type === 'txt') {
            $attributes['content'] = $request->input('txt_content');
        }

        if ($content->hasFile()) {
            $attributes['description'] = $request->input('description');

            if ($request->hasFile('file')) {
                $oldFile = $content->file_name;
                $attributes['file_name'] = $this->storage->storeLessonFile($request->file('file'), $content->courses_id);
                $attributes['extension'] = strtolower($request->file('file')->getClientOriginalExtension());
            }
        }

        $content->update($attributes);

        if (isset($oldFile)) {
            $this->storage->deleteLessonFile($oldFile);
        }

        toast(__('Data updated successfully'), 'success');

        return redirect()->route('teacher.course.contents.home', $content->course->url);
    }

    public function destroy(Content $content): RedirectResponse
    {
        $this->authorizeOwner($content);

        $file = $content->hasFile() ? $content->file_name : null;

        $course = $content->course;
        $content->delete();
        $course->refreshLessonCounts();
        $this->storage->deleteLessonFile($file);

        toast(__('Content deleted successfully.'), 'success');

        return back();
    }

    /**
     * Swap the item with its neighbour above or below.
     */
    public function move(Content $content, string $direction): RedirectResponse
    {
        $this->authorizeOwner($content);

        $neighbour = Content::where('courses_id', $content->courses_id)
            ->where('serial', $direction === 'up' ? '<' : '>', $content->serial)
            ->orderBy('serial', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            DB::transaction(function () use ($content, $neighbour): void {
                [$content->serial, $neighbour->serial] = [$neighbour->serial, $content->serial];
                $content->save();
                $neighbour->save();
            });
        }

        return back();
    }

    private function authorizeOwner(Content $content): void
    {
        abort_unless($content->course?->user_id === Auth::id(), 403);
    }
}
