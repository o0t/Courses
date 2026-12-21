<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Word search over the columns listed in $searchable, in every language.
 *
 * Every word must match somewhere, in any order, so "laravel omar" finds Omar's Laravel course.
 * "relation.column" looks in a related model, and translated columns are searched in Arabic too.
 */
trait Searchable
{
    private const MAX_SEARCH_WORDS = 6;

    /**
     * @param  Builder<static>  $query
     */
    public function scopeSearch(Builder $query, string $search): void
    {
        $words = Str::of($search)->squish()->explode(' ')->filter()->take(self::MAX_SEARCH_WORDS);

        foreach ($words as $word) {
            $query->where(function (Builder $match) use ($word): void {
                foreach ($this->searchableColumns() as $relation => $columns) {
                    if ($relation === '') {
                        $match->orWhere(fn (Builder $own) => self::whereAnyContains($own, $columns, $word));
                    } else {
                        $match->orWhereHas($relation, fn (Builder $related) => $related->where(fn (Builder $inner) => self::whereAnyContains($inner, $columns, $word)));
                    }
                }
            });
        }
    }

    /**
     * Names that start with the search come first, then names that contain it, then the other matches.
     *
     * @param  Builder<static>  $query
     */
    public function scopeOrderByRelevance(Builder $query, string $search, string $column = 'title'): void
    {
        $search = Str::squish($search);
        $names = self::expressions($query, [$column]);
        $matches = implode(' or ', array_map(fn (string $name): string => "{$name} like ? escape '!'", $names));

        $query->orderByRaw("case when {$matches} then 0 when {$matches} then 1 else 2 end", [
            ...array_fill(0, count($names), self::escapeLike($search).'%'),
            ...array_fill(0, count($names), '%'.self::escapeLike($search).'%'),
        ]);
    }

    /**
     * @return array<string, list<string>> columns by relation; '' holds the model's own columns
     */
    private function searchableColumns(): array
    {
        return collect($this->searchable)
            ->groupBy(fn (string $path): string => Str::contains($path, '.') ? Str::before($path, '.') : '')
            ->map(fn ($paths): array => $paths->map(fn (string $path): string => Str::afterLast($path, '.'))->all())
            ->all();
    }

    /**
     * @param  list<string>  $columns
     */
    private static function whereAnyContains(Builder $query, array $columns, string $word): void
    {
        foreach (self::expressions($query, $columns) as $expression) {
            $query->orWhereRaw("{$expression} like ? escape '!'", ['%'.self::escapeLike($word).'%']);
        }
    }

    /**
     * Lower-cased SQL for each column, since text read from a JSON column is compared case-sensitively.
     *
     * @param  list<string>  $columns
     * @return list<string>
     */
    private static function expressions(Builder $query, array $columns): array
    {
        $model = $query->getModel();
        $translatable = method_exists($model, 'translatableAttributes') ? $model->translatableAttributes() : [];

        return collect($columns)
            ->flatMap(fn (string $column): array => in_array($column, $translatable, true) ? [$column, "translations->ar->{$column}"] : [$column])
            ->map(fn (string $column): string => 'lower('.$query->getQuery()->getGrammar()->wrap($query->qualifyColumn($column)).')')
            ->all();
    }

    private static function escapeLike(string $text): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($text));
    }
}
