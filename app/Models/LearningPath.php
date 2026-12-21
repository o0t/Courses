<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * An ordered sequence of courses that leads to one goal, such as "Front-end developer".
 */
class LearningPath extends Model
{
    use HasTranslations, Searchable;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['title', 'summary', 'description'];

    /**
     * What the site search looks in.
     *
     * @var list<string>
     */
    protected array $searchable = ['title', 'summary', 'description', 'courses.title'];

    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The courses of the path, in the order students should take them.
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Courses::class, 'learning_path_course', 'learning_path_id', 'course_id')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }
}
