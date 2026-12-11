<?php

namespace App\Http\Controllers\Teacher\Course;

use App\Http\Controllers\Controller;
use App\Http\Requests\FormCreateCourse;
use App\Models\AboutCourse;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Services\ContentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Tags\Tag;

class ManagementController extends Controller
{
    public function __construct() {}

    public function index(): View
    {
        $Courses = Courses::with('tags')->where('user_id', Auth::id())->latest()->get();
        $courseIds = $Courses->pluck('id');
        $lessonIds = Content::whereIn('courses_id', $courseIds)->lessons()->pluck('id');

        $stats = [
            ['label' => 'Courses', 'value' => $Courses->count(), 'icon' => 'bx-book-content', 'color' => 'blue'],
            ['label' => 'Students', 'value' => Subscribers::whereIn('courses_id', $courseIds)->distinct('user_id')->count('user_id'), 'icon' => 'bx-group', 'color' => 'green'],
            ['label' => 'Lessons', 'value' => $lessonIds->count(), 'icon' => 'bx-play-circle', 'color' => 'orange'],
            ['label' => 'Comments', 'value' => Comments::whereIn('content_id', $lessonIds)->count(), 'icon' => 'bx-message-dots', 'color' => 'purple'],
        ];

        $latestComments = Comments::with(['user', 'content.course'])
            ->whereIn('content_id', $lessonIds)
            ->where('user_id', '!=', Auth::id())
            ->latest()
            ->limit(6)
            ->get();

        return view('teacher.course.home', compact('Courses', 'stats', 'latestComments'));
    }

    /*
    |--------------------------------------------------------------------------
    |           Create function
    |--------------------------------------------------------------------------
    */

    public function CreateCourse(FormCreateCourse $request)
    {

        $CreateCourse = Courses::create([
            'user_id' => Auth::user()->id,
            'title' => $request->input('course-title'),
            'level' => $request->input('level'),
            'url' => $request->input('course-url'),
            'token' => Str::random(40),
        ]);

        AboutCourse::create([
            'course_id' => $CreateCourse->id,
        ]);

        toast(__('The course was created successfully'), 'success');

        return back();
    }

    /*
    |--------------------------------------------------------------------------
    |                           Update function
    |--------------------------------------------------------------------------
    */

    public function CourseSettings($url)
    {

        $Course = Courses::where('url', $url)->where('user_id', Auth::user()->id)->first();

        if (! $Course) {
            return back();
        }

        $categories = Tag::get();

        return view('teacher.course._course-settings', compact('Course', 'categories'));
    }

    public function CourseDisplayInformation($url)
    {

        $Course = Courses::where('url', $url)->where('user_id', Auth::user()->id)->first();

        if (! $Course) {
            return back();
        }

        return view('teacher.course._course-display', compact('Course'));

    }

    /**
     * Sets the course free or paid, and its price. Payments are simulated on the demo site.
     */
    public function updatePricing(Request $request, string $url): RedirectResponse
    {
        $course = Courses::where('url', $url)->where('user_id', Auth::id())->firstOrFail();

        $validated = $request->validate([
            'subscribers_status' => ['required', 'in:free,paid'],
            'price' => ['required_if:subscribers_status,paid', 'nullable', 'numeric', 'min:0', 'max:5000'],
        ]);

        $isPaid = $validated['subscribers_status'] === 'paid';

        if ($isPaid && (float) ($validated['price'] ?? 0) < 1) {
            return back()->withErrors(['price' => __('A paid course needs a price of at least 1 riyal.')])->withInput();
        }

        $course->update([
            'subscribers_status' => $validated['subscribers_status'],
            'price' => $isPaid ? $validated['price'] : 0,
        ]);

        toast(__('Price saved'), 'success');

        return back();
    }

    public function CourseSettingsUpdate(Request $request, $url)
    {

        $course = Courses::where('url', $url)->where('user_id', Auth::user()->id)->first();

        if (! $course) {
            return back()->with('error', __('Course not found.'));
        }

        // Prepare the input data
        $input = $request->only('title', 'course-url', 'level', 'course_category', 'language');

        // Check if the input values have changed
        $hasChanged = $input['title'] !== $course->title ||
                      $input['course-url'] !== $course->url ||
                      $input['level'] !== $course->level ||
                      ($input['language'] ?? null) !== $course->language ||
                      $request->hasFile('image') ||
                      $input['course_category'] !== optional($course->tags->first())->id;

        // Validate only if values have changed
        if ($hasChanged) {
            $validator = Validator::make($input, [
                'title' => ['required', 'string', 'max:50', 'min:3', 'not_regex:/[\/\\\\?#%]/'],
                'course-url' => 'required|string|regex:/^[^\s]+$/|max:255|unique:courses,url,'.$course->id,
                'level' => 'nullable|string|in:beginner,intermediate,professional,all',
                'language' => 'nullable|string|max:50',
                'course_category' => 'nullable|integer|exists:tags,id',
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            if ($request->filled('course_category')) {
                // Detach existing tags
                $course->detachTags($course->tags()->pluck('id')->toArray());

                // Get the new tag
                $newTag = Tag::find($input['course_category']);

                // Check if the tag exists before syncing
                if ($newTag) {
                    // Sync the new tag as an array
                    $course->syncTags([$newTag->name]);

                } else {
                    return back()->with('error', __('Tag not found.')); // Handle the case where the tag doesn't exist
                }
            }

            $photo = $course->photo;

            if ($request->hasFile('image')) {
                $uniqueName = Str::random(10).'.'.$request->file('image')->getClientOriginalExtension();
                $photo = 'storage/'.Storage::disk('public')->putFileAs('course_img', $request->file('image'), $uniqueName);
            }

            $course->update([
                'title' => $request->title,
                'level' => $request->level,
                'language' => $request->filled('language') ? trim($request->language) : null,
                'url' => $request->input('course-url'),
                'photo' => $photo,
            ]);

            toast(__('The course was updated successfully'), 'success');
        } else {
            toast(__('No changes were made'), 'info');
        }

        return back();

        // $Course = Courses::where('url',$url)->where('user_id',Auth::user()->id)->first();

        // if (!$Course) {
        //     return back();
        // }

        // $validator = Validator::make($request->all(), [
        //     'title'             => 'required|string|max:50|min:3',
        //     'course-url"'       => 'required|string|regex:/^[^\s]+$/|max:255|unique:courses,url',
        //     'level'             => 'nullable|string|in:beginner,intermediate,professional,all',
        //     'course_category'   => 'nullable|integer|exists:tags,id',
        // ]);

        // // Validate the request
        // if ($validator->fails()) {
        //     return back()->withErrors($validator)->withInput();
        // }

        // // First, detach any existing tags
        // $Course->detachTags($Course->tags()->pluck('id')->toArray());

        // // Check if a tag is provided in the request
        // if (!empty($request->course_category)) {
        //     // Get the tag ID from the request
        //     $tagId = $request->course_category;

        //     // Sync the tag using its ID
        //     $Course->syncTags([$tagId]); // Wrap in an array to ensure it's treated as a single tag
        // }

        // toast(__('The course was created successfully'),'success');

        // return back();

    }

    public function CourseDisplayInformationUpdate(Request $request, ContentStorage $storage, $id)
    {
        $course = Courses::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

        $validator = Validator::make($request->all(), [
            'introductory_video' => ['nullable', 'file', 'extensions:'.implode(',', config('content.video_extensions')), 'max:'.config('content.max_video_kb')],
            'course_information' => 'nullable|max:5000',
            'recommended_course' => 'nullable|max:5000',
            'learn_course' => 'nullable|max:5000',
            'benefits_course' => 'nullable|max:5000',
            'practical_projects' => 'nullable|string|max:3000',
        ]);

        if ($validator->fails()) {
            toast($validator->errors()->first(), 'error');

            return back()->withErrors($validator)->withInput();
        }

        if ($request->hasFile('introductory_video')) {
            $oldVideo = $course->introductory_video;
            $course->update(['introductory_video' => $storage->storeIntroVideo($request->file('introductory_video'))]);

            if ($oldVideo) {
                $storage->deleteIntroVideo(str_contains($oldVideo, '/') ? $oldVideo : 'introductory_video/'.$oldVideo);
            }
        }

        AboutCourse::updateOrCreate(
            ['course_id' => $course->id],
            $request->only(['course_information', 'recommended_course', 'learn_course', 'benefits_course'])
                + ['practical_projects' => $this->parseProjects((string) $request->input('practical_projects'))],
        );

        toast(__('Data updated successfully'), 'success');

        return back();
    }

    /**
     * Send a draft course to the admins for review before it goes public.
     */
    public function submitForReview(string $url): RedirectResponse
    {
        $course = Courses::where('url', $url)->where('user_id', Auth::id())->firstOrFail();

        if (! in_array($course->status, [Courses::STATUS_DRAFT, 'customized'], true)) {
            toast(__('Only draft courses can be sent for review.'), 'error');

            return back();
        }

        if (! Content::where('courses_id', $course->id)->lessons()->exists()) {
            toast(__('Add at least one lesson before sending the course for review.'), 'error');

            return back();
        }

        $course->update(['status' => Courses::STATUS_IN_REVIEW, 'submitted_at' => now(), 'review_note' => null]);

        toast(__('The course was sent for review.'), 'success');

        return back();
    }

    /**
     * Turn the "one project per line: Title | description" text into a list.
     *
     * @return list<array{title: string, description: string}>
     */
    private function parseProjects(string $text): array
    {
        return collect(preg_split('/\R/', $text))
            ->map(fn (string $line) => array_map('trim', explode('|', $line, 2)) + [1 => ''])
            ->filter(fn (array $parts) => $parts[0] !== '')
            ->map(fn (array $parts) => ['title' => mb_substr($parts[0], 0, 120), 'description' => mb_substr($parts[1], 0, 300)])
            ->take(10)
            ->values()
            ->all();
    }
}
