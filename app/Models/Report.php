<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A problem a user reported to the admins.
 */
class Report extends Model
{
    use HasTranslations;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['title', 'description'];

    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /** Waiting for the support team. */
    public const STATUS_OPEN = 'open';

    /** The support team replied; waiting for the member. */
    public const STATUS_ANSWERED = 'answered';

    public const STATUS_RESOLVED = 'resolved';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_OPEN, self::STATUS_ANSWERED, self::STATUS_RESOLVED];

    protected $fillable = ['user_id', 'title', 'description', 'attachment', 'status', 'last_reply_at'];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The conversation after the first message, oldest first.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ReportMessage::class)->oldest()->orderBy('id');
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    /**
     * Adds a message. A reply from an admin marks the ticket answered; one from the member reopens it.
     */
    public function reply(User $author, string $body): ReportMessage
    {
        $message = $this->messages()->create(['user_id' => $author->id, 'body' => $body]);

        $this->update([
            'status' => $author->hasRole('admin') && $author->isNot($this->user) ? self::STATUS_ANSWERED : self::STATUS_OPEN,
            'last_reply_at' => now(),
        ]);

        return $message;
    }
}
