<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's project for a course, reviewed by the teacher or a teaching assistant.
 */
class ProjectSubmission extends Model
{
    use HasTranslations;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['title', 'notes', 'feedback'];

    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_CHANGES = 'changes_requested';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'grade' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Courses::class, 'course_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Tabler colour and label for the status badge.
     *
     * @return array{0: string, 1: string}
     */
    public function statusBadge(): array
    {
        return match ($this->status) {
            self::STATUS_APPROVED => ['bg-green-lt', 'Approved'],
            self::STATUS_CHANGES => ['bg-orange-lt', 'Changes requested'],
            default => ['bg-blue-lt', 'Waiting for review'],
        };
    }
}
