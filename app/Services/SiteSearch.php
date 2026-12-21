<?php

namespace App\Services;

use App\Models\Articles;
use App\Models\Content;
use App\Models\Courses;
use App\Models\LearningPath;
use App\Models\Projects;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * One search over everything the public can see: courses, lessons, learning paths, articles and projects.
 */
class SiteSearch
{
    /** Result types in the order they are shown, with their label and icon. */
    public const TYPES = [
        'courses' => ['label' => 'Courses', 'icon' => 'bx-book-content'],
        'paths' => ['label' => 'Learning paths', 'icon' => 'bx-git-branch'],
        'lessons' => ['label' => 'Lessons', 'icon' => 'bx-play-circle'],
        'articles' => ['label' => 'Articles', 'icon' => 'bx-news'],
        'projects' => ['label' => 'Projects', 'icon' => 'bx-rocket'],
    ];

    public const MIN_LENGTH = 2;

    /**
     * @return array<string, int>
     */
    public function counts(string $search): array
    {
        return array_map(fn (string $type): int => $this->query($type, $search)->count(), array_combine(array_keys(self::TYPES), array_keys(self::TYPES)));
    }

    /**
     * @return Collection<int, array{title: string, subtitle: string, url: string, image: ?string, icon: string}>
     */
    public function top(string $type, string $search, int $limit): Collection
    {
        return $this->query($type, $search)->limit($limit)->get()->map(fn ($result): array => $this->present($type, $result));
    }

    public function paginate(string $type, string $search, int $perPage = 12): LengthAwarePaginator
    {
        return $this->query($type, $search)->paginate($perPage)->withQueryString()->through(fn ($result): array => $this->present($type, $result));
    }

    private function query(string $type, string $search): Builder
    {
        $query = match ($type) {
            'courses' => Courses::published()->with('User'),
            'paths' => LearningPath::published()->withCount(['courses' => fn (Builder $courses) => $courses->published()]),
            'lessons' => Content::lessons()->with('course')->whereHas('course', fn (Builder $course) => $course->published()),
            'articles' => Articles::with('User')->where('status', 'general'),
            'projects' => Projects::with('User')->where('status', 'general'),
        };

        return $query->search($search)
            ->orderByRelevance($search, $type === 'projects' ? 'name' : 'title')
            ->when($type === 'courses', fn (Builder $courses) => $courses->orderByDesc('subscribers'))
            ->orderBy('id');
    }

    /**
     * @return array{title: string, subtitle: string, url: string, image: ?string, icon: string}
     */
    private function present(string $type, Courses|LearningPath|Content|Articles|Projects $result): array
    {
        $details = match ($type) {
            'courses' => [
                'title' => $result->title,
                'subtitle' => collect([$result->User ? $result->User->first_name.' '.$result->User->last_name : null, __(ucfirst($result->level))])->filter()->implode(' · '),
                'url' => route('course.view', $result->url),
                'image' => asset($result->photo),
            ],
            'paths' => [
                'title' => __($result->title),
                'subtitle' => trans_choice(':count course|:count courses', $result->courses_count),
                'url' => route('paths.show', $result),
            ],
            'lessons' => [
                'title' => $result->title,
                'subtitle' => $result->course->title,
                'url' => route('course.view', $result->course->url),
                'icon' => Content::TYPE_ICONS[$result->type] ?? self::TYPES['lessons']['icon'],
            ],
            'articles' => [
                'title' => $result->title,
                'subtitle' => Str::limit(trim(strip_tags((string) $result->article)), 90),
                'url' => route('articles.details', $result->token),
            ],
            'projects' => [
                'title' => $result->name,
                'subtitle' => Str::limit(trim(strip_tags((string) $result->description)), 90),
                'url' => route('projects.details', $result->token),
            ],
        };

        return $details + ['image' => null, 'icon' => self::TYPES[$type]['icon']];
    }
}
