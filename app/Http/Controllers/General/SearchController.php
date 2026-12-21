<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Services\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    /** Results shown per type while all types are listed together. */
    private const PER_SECTION = 6;

    /** Suggestions shown per type under the search box. */
    private const SUGGESTIONS = ['courses' => 5, 'paths' => 2, 'lessons' => 3, 'articles' => 2, 'projects' => 2];

    public function __construct(private SiteSearch $siteSearch) {}

    public function index(Request $request): View
    {
        $search = $this->term($request);
        $type = in_array($request->query('type'), array_keys(SiteSearch::TYPES), true) ? $request->query('type') : null;
        $isSearching = mb_strlen($search) >= SiteSearch::MIN_LENGTH;
        $counts = $isSearching ? $this->siteSearch->counts($search) : [];
        $total = array_sum($counts);

        return view('search.index', [
            'search' => $search,
            'type' => $type,
            'isSearching' => $isSearching,
            'counts' => $counts,
            'total' => $total,
            'results' => $isSearching && $type ? $this->siteSearch->paginate($type, $search) : null,
            'sections' => $type ? collect() : collect($counts)->filter()->map(fn (int $count, string $section) => $this->siteSearch->top($section, $search, self::PER_SECTION)),
            'popularCourses' => $total === 0 ? Courses::published()->with(['tags', 'User'])->orderByDesc('subscribers')->limit(4)->get() : collect(),
        ]);
    }

    /**
     * The list under the search box while someone types.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $search = $this->term($request);

        if (mb_strlen($search) < SiteSearch::MIN_LENGTH) {
            return response()->json([]);
        }

        return response()->json(collect(self::SUGGESTIONS)
            ->map(fn (int $limit, string $type): array => [
                'label' => __(SiteSearch::TYPES[$type]['label']),
                'items' => $this->siteSearch->top($type, $search, $limit),
            ])
            ->filter(fn (array $group): bool => $group['items']->isNotEmpty())
            ->values());
    }

    private function term(Request $request): string
    {
        $term = $request->query('q');

        return is_string($term) ? Str::limit(Str::squish($term), 100, '') : '';
    }
}
