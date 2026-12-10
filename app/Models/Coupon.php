<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A discount code, for every paid course or for one course.
 */
class Coupon extends Model
{
    protected $fillable = ['code', 'percent_off', 'course_id', 'max_uses', 'used_count', 'expires_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'percent_off' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Courses::class, 'course_id');
    }

    public static function findByCode(?string $code): ?self
    {
        return filled($code) ? static::where('code', strtoupper(trim($code)))->first() : null;
    }

    /**
     * Why the coupon cannot be used on this course, or null when it can.
     */
    public function problemFor(Courses $course): ?string
    {
        return match (true) {
            ! $this->is_active => __('This coupon is no longer active.'),
            $this->expires_at !== null && $this->expires_at->isPast() => __('This coupon has expired.'),
            $this->max_uses !== null && $this->used_count >= $this->max_uses => __('This coupon has been used up.'),
            $this->course_id !== null && $this->course_id !== $course->id => __('This coupon is for another course.'),
            default => null,
        };
    }

    public function discountOn(float $price): float
    {
        return round($price * $this->percent_off / 100, 2);
    }
}
