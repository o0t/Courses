<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Models\LearningPath;
use App\Models\Subscribers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Tags\Tag;

/**
 * Public browsing: learning paths and the filtered course catalog.
 */
class CatalogController extends Controller
{
    /** Levels a student can filter by, in the order they are shown. */
    public const LEVELS = ['beginner', 'intermediate', 'professional', 'all'];

    public function paths(): View
    {
        $paths = LearningPath::published()
            ->with(['courses' => fn ($query) => $query->published()])
            ->orderBy('sort')
            ->get();

        return view('paths.index', compact('paths'));
    }

    public function path(LearningPath $path): View
    {
        abort_unless($path->is_published, 404);

        $courses = $path->courses()->published()->with(['tags', 'User'])->withCount(['Subscribers'])->get();

        $joinedCourseIds = Auth::check()
            ? Subscribers::where('user_id', Auth::id())->whereIn('courses_id', $courses->pluck('id'))->pluck('courses_id')
            : collect();

        return view('paths.show', compact('path', 'courses', 'joinedCourseIds'));
    }

    public function courses(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'in:'.implode(',', self::LEVELS)],
            'language' => ['nullable', 'string', 'max:50'],
            'price' => ['nullable', 'in:free,paid'],
            'category' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:popular,latest,rating'],
        ]);

        $courses = Courses::published()
            ->with(['tags', 'User'])
            ->when($filters['q'] ?? null, fn ($query, string $search) => $query->search($search)->orderByRelevance($search))
            ->when($filters['level'] ?? null, fn ($query, string $level) => $query->where('level', $level))
            ->when($filters['language'] ?? null, fn ($query, string $language) => $query->where('language', $language))
            ->when($filters['price'] ?? null, fn ($query, string $price) => $query->where('subscribers_status', $price))
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->withAnyTags([$category]))
            ->when(($filters['sort'] ?? 'popular') === 'popular', fn ($query) => $query->orderByDesc('subscribers'))
            ->when(($filters['sort'] ?? null) === 'latest', fn ($query) => $query->latest())
            ->when(($filters['sort'] ?? null) === 'rating', fn ($query) => $query->orderByDesc('rating'))
            ->paginate(12)
            ->withQueryString();

        $languages = Courses::published()->whereNotNull('language')->distinct()->orderBy('language')->pluck('language');
        $categories = Tag::orderBy('order_column')->get();
        $levels = self::LEVELS;

        return view('courses.catalog', compact('courses', 'filters', 'languages', 'categories', 'levels'));
    }
}
