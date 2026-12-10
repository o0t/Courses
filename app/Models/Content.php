<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Content extends Model
{
    use HasFactory;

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

    public function ContentSection()
    {
        return $this->hasMany(ContentSection::class, 'content_id', 'id');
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
