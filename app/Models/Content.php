<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Content extends Model
{
    use HasTranslations, Searchable;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['title', 'content', 'description'];

    /**
     * What the site search looks in.
     *
     * @var list<string>
     */
    protected array $searchable = ['title'];

    use HasFactory;

    /** Minimum score, in percent, that completes a quiz lesson. */
    public const QUIZ_PASS_PERCENT = 70;

    /** Lesson types and their icons. */
    public const TYPE_ICONS = [
        'video' => 'bx-play-circle',
        'file' => 'bx-file',
        'txt' => 'bx-text',
        'quiz' => 'bx-list-check',
        'exercise' => 'bx-code-block',
    ];

    protected $guarded = [];

    public function courses()
    {
        return $this->belongsToMany(Courses::class, 'courses_contents');
    }

    /**
     * The course this content belongs to, through its courses_id column.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Courses::class, 'courses_id');
    }

    public function Comments()
    {
        return $this->hasMany(Comments::class, 'content_id', 'id');
    }

    public function isSection(): bool
    {
        return $this->is_section === 'yes';
    }

    public function hasFile(): bool
    {
        return in_array($this->type, ['video', 'file'], true) && filled($this->file_name);
    }

    /**
     * Lessons only, without section headers.
     *
     * @param  Builder<Content>  $query
     */
    public function scopeLessons(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('is_section')->orWhere('is_section', '!=', 'yes'));
    }

    public function isQuiz(): bool
    {
        return $this->type === 'quiz';
    }

    public function isExercise(): bool
    {
        return $this->type === 'exercise';
    }

    /**
     * Quiz questions stored as JSON in the content column.
     *
     * @return list<array{question: string, options: list<string>, answer: int}>
     */
    public function quizQuestions(): array
    {
        $data = $this->isQuiz() ? json_decode((string) $this->content, true) : null;

        return is_array($data['questions'] ?? null) ? $data['questions'] : [];
    }

    /**
     * Coding exercise stored as JSON in the content column.
     *
     * @return array{instructions: string, starter: string, tests: list<array{name: string, code: string}>}
     */
    public function exercise(): array
    {
        $data = $this->isExercise() ? json_decode((string) $this->content, true) : null;

        return [
            'instructions' => (string) ($data['instructions'] ?? ''),
            'starter' => (string) ($data['starter'] ?? ''),
            'tests' => is_array($data['tests'] ?? null) ? $data['tests'] : [],
        ];
    }

    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Content $content): void {
            $content->serial ??= static::generateUniqueSerial($content->courses_id);
            $content->token ??= (string) Str::uuid();
        });
    }

    protected static function generateUniqueSerial(int $courseId): int
    {
        return (static::where('courses_id', $courseId)->max('serial') ?: 0) + 1;
    }
}
