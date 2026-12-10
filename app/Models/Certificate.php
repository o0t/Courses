<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Proof that a student finished a course. Anyone can check it with its public code.
 */
class Certificate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Courses::class, 'course_id');
    }

    /**
     * Issue the certificate once; later calls return the same one.
     */
    public static function issueFor(User $user, Courses $course): self
    {
        return static::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['code' => static::newCode(), 'issued_at' => now()],
        );
    }

    /**
     * A short code that is easy to read aloud: RQB-XXXX-XXXX without look-alike characters.
     */
    public static function newCode(): string
    {
        do {
            $characters = collect(str_split('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'));
            $code = 'RQB-'.$characters->random(4)->implode('').'-'.$characters->random(4)->implode('');
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
