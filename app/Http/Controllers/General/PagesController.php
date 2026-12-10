<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\Articles;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Information;
use App\Models\LearningPath;
use App\Models\Projects;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Tags\Tag;
use Symfony\Component\HttpFoundation\Response;

class PagesController extends Controller
{
    public function index()
    {
        $categories = Tag::get();
        $Information = new Information([
            'courses' => Courses::where('status', 'general')->count(),
            'students' => User::whereHas('roles', fn ($query) => $query->where('name', 'student'))->count(),
            'teachers' => User::whereHas('roles', fn ($query) => $query->where('name', 'teacher'))->count(),
            'Lessons' => Content::where('is_section', 'no')->count(),
        ]);

        $courseCounts = $categories->mapWithKeys(fn (Tag $tag) => [$tag->id => Courses::withAnyTags([$tag])->count()]);

        $popularCourses = Courses::with(['tags', 'User'])
            ->where('status', 'general')
            ->orderByDesc('subscribers')
            ->limit(8)
            ->get();

        $latestProjects = Projects::with('user')->where('status', 'general')->latest()->limit(3)->get();
        $latestArticles = Articles::with('user')->where('status', 'general')->latest()->limit(3)->get();

        $paths = LearningPath::published()->with(['courses' => fn ($query) => $query->published()])->orderBy('sort')->limit(3)->get();
        $testimonials = Testimonial::featured()->with(['user', 'course'])->latest()->limit(6)->get();

        return view('welcom', compact('categories', 'Information', 'courseCounts', 'popularCourses', 'latestProjects', 'latestArticles', 'paths', 'testimonials'));
    }

    public function category(string $category): View
    {
        return $this->categoryPage($category, null);
    }

    public function LatestCategoryCourses(string $category): View
    {
        return $this->categoryPage($category, 'latest');
    }

    public function OldestCategoryCourses(string $category): View
    {
        return $this->categoryPage($category, 'oldest');
    }

    /**
     * Public courses of one category, most popular first unless sorted by date.
     */
    private function categoryPage(string $category, ?string $status): View
    {
        $tag = Tag::where('name->en', $category)->orWhere('name->ar', $category)->firstOrFail();

        $Courses = Courses::with(['tags', 'User'])
            ->withAnyTags([$tag])
            ->where('status', 'general')
            ->when($status === 'latest', fn ($query) => $query->latest())
            ->when($status === 'oldest', fn ($query) => $query->oldest())
            ->when($status === null, fn ($query) => $query->orderByDesc('subscribers'))
            ->paginate(12);

        $categories = Tag::get();

        return view('category-courses', compact('status', 'Courses', 'categories', 'category', 'tag'));
    }

    public function Projects(Request $request): View
    {
        $categories = Tag::get();
        $search = trim((string) $request->query('search'));

        $Projects = Projects::with(['user', 'courses'])
            ->where('status', 'general')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%')->orWhere('translations->ar->name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('projects.home', compact('categories', 'Projects', 'search'));
    }

    public function Articles(Request $request): View
    {
        $categories = Tag::get();
        $search = trim((string) $request->query('search'));

        $Articles = Articles::with(['user', 'courses'])
            ->where('status', 'general')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%')->orWhere('translations->ar->title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('articles.home', compact('categories', 'Articles', 'search'));
    }

    public function ArticleDetails($token)
    {

        $categories = Tag::get();

        $Article = Articles::with(['user', 'courses'])->where('token', $token)->firstOrFail();
        $Article->increment('views');

        return view('articles.article-details', compact('categories', 'Article'));

    }

    public function ProjectDetails($token)
    {

        $Project = Projects::with('user')->where('token', $token)->firstOrFail();
        $Project->increment('views');

        $categories = Tag::get();

        $Course = Courses::find($Project->courses_id);

        return view('projects.project-details', compact('categories', 'Project', 'Course'));

    }

    public function ArticleImages(string $name): Response
    {
        return $this->imageResponse('article_images/'.basename($name));
    }

    public function ProjectImages(string $name): Response
    {
        return $this->imageResponse('project_images/'.basename($name));
    }

    /**
     * Send an uploaded image kept on the S3/MinIO disk through a short-lived link.
     */
    private function imageResponse(string $path): Response
    {
        $disk = Storage::disk('minio');

        abort_unless($disk->exists($path), 404);

        return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(30)));
    }

    public function FormSearchCourses(Request $request): JsonResponse
    {
        $validated = $request->validate(['search' => ['required', 'string', 'min:2', 'max:200']]);

        $courses = Courses::with('tags')
            ->published()
            ->titleLike($validated['search'])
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
