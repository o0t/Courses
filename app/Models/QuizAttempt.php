<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One graded submission of a quiz lesson.
 */
class QuizAttempt extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function percentage(): int
    {
        return $this->total === 0 ? 0 : (int) round($this->score / $this->total * 100);
    }

    public function passed(): bool
    {
        return $this->percentage() >= Content::QUIZ_PASS_PERCENT;
    }
}
