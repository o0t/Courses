<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\Articles;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Information;
use App\Models\Projects;
use App\Models\User;
use finfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Tags\Tag;

class PagesController extends Controller
{
    public function index()
    {
        $categories = Tag::get();
        $Information = new Information([
            'courses' => Courses::count(),
            'students' => User::whereHas('roles', fn ($query) => $query->where('name', 'student'))->count(),
            'teachers' => User::whereHas('roles', fn ($query) => $query->where('name', 'teacher'))->count(),
            'Lessons' => Content::count(),
        ]);

        return view('welcom', compact('categories', 'Information'));
    }

    public function category($category)
    {

        $tag = Tag::where('name->en', $category)->first();

        if ($tag) {
            $Courses = Courses::withAnyTags([$tag->getTranslation('name', 'en')])->paginate(20);
        } else {
            return back();
        }

        $categories = Tag::get();
        $status = null;

        return view('category-courses', compact('status', 'Courses', 'categories', 'category'));

    }

    public function LatestCategoryCourses($category)
    {

        $tag = Tag::where('name->en', $category)->first();

        if ($tag) {
            $Courses = Courses::withAnyTags([$tag->getTranslation('name', 'en')])->latest()->paginate(20);
        } else {
            return back();
        }

        $categories = Tag::get();
        $status = 'latest';

        return view('category-courses', compact('status', 'Courses', 'categories', 'category'));

    }

    public function OldestCategoryCourses($category)
    {

        $tag = Tag::where('name->en', $category)->first();

        if ($tag) {
            $Courses = Courses::withAnyTags([$tag->getTranslation('name', 'en')])->oldest()->paginate(20);
        } else {
            return back();
        }

        $categories = Tag::get();
        $status = 'oldest';

        return view('category-courses', compact('status', 'Courses', 'categories', 'category'));

    }

    public function Projects()
    {

        $categories = Tag::get();

        $Projects = Projects::with('user')->orderBy('created_at', 'DESC')->paginate(15);

        return view('projects.home', compact('categories', 'Projects'));
    }

    public function Articles()
    {

        $categories = Tag::get();

        $Articles = Articles::with('user')->orderBy('created_at', 'DESC')->paginate(15);

        return view('articles.home', compact('categories', 'Articles'));
    }

    public function ArticleDetails($token)
    {

        $categories = Tag::get();

        $Article = Articles::with('user')->where('token', $token)->firstOrFail();

        return view('articles.article-details', compact('categories', 'Article'));

    }

    public function ProjectDetails($token)
    {

        $Project = Projects::where('token', $token)->firstOrFail();

        $categories = Tag::get();

        $Course = Courses::find($Project->courses_id);

        return view('projects.project-details', compact('categories', 'Project', 'Course'));

    }

    public function ArticleImages(string $name): JsonResponse
    {
        return $this->imageResponse('article_images/'.basename($name));
    }

    public function ProjectImages(string $name): JsonResponse
    {
        return $this->imageResponse('project_images/'.basename($name));
    }

    /**
     * Return an uploaded image as base64 JSON, the format the project and article pages read.
     */
    private function imageResponse(string $path): JsonResponse
    {
        $disk = Storage::disk('minio');

        if (! $disk->exists($path)) {
            return response()->json(['status' => 'error', 'message' => 'File not found.'], 404);
        }

        $fileContent = $disk->get($path);

        return response()->json([
            'message' => 'File retrieved successfully.',
            'mime_type' => (new finfo(FILEINFO_MIME_TYPE))->buffer($fileContent),
            'status' => 'success',
            'file_content' => base64_encode($fileContent),
        ]);
    }

    public function FormSearchCourses(Request $request): JsonResponse
    {
        $validated = $request->validate(['search' => ['required', 'string', 'min:2', 'max:200']]);

        $courses = Courses::with('tags')
            ->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $validated['search']).'%')
            ->limit(10)
            ->get()
            ->map(fn (Courses $course): array => [
                'title' => $course->title,
                'url' => route('course.view', $course->url),
                'tags' => $course->tags->map(fn ($tag) => $tag->name)->values(),
            ]);

        return response()->json($courses);
    }
}
