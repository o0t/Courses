<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Tags\HasTags;

class Courses extends Model
{
    use HasTranslations, Searchable;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['title', 'review_note'];

    /**
     * What the site search looks in.
     *
     * @var list<string>
     */
    protected array $searchable = ['title', 'language', 'tags.name->en', 'tags.name->ar', 'User.first_name', 'User.last_name', 'AboutCourse.course_information'];

    use HasFactory , HasTags;

    /** Not visible to the public; the teacher is still writing it. */
    public const STATUS_DRAFT = 'private';

    /** Sent to the admins for review. */
    public const STATUS_IN_REVIEW = 'waiting';

    /** Approved and visible to everyone. */
    public const STATUS_PUBLISHED = 'general';

    /** Closed by an admin. */
    public const STATUS_CLOSED = 'closed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'price' => 'float',
        ];
    }

    public function User()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function content()
    {
        return $this->belongsToMany(Content::class, 'courses_contents');
    }

    public function AboutCourse()
    {
        return $this->hasOne(AboutCourse::class, 'course_id', 'id');
    }

    public function Subscribers()
    {
        return $this->hasMany(Subscribers::class, 'courses_id', 'id');
    }

    public function Categories()
    {
        return $this->belongsToMany(Categories::class, 'courses_categories', 'course_id', 'category_id');
    }

    /**
     * Teaching assistants who help the teacher answer questions and review projects.
     */
    public function assistants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_assistants', 'course_id', 'user_id')->withTimestamps();
    }

    public function learningPaths(): BelongsToMany
    {
        return $this->belongsToMany(LearningPath::class, 'learning_path_course', 'course_id', 'learning_path_id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isPaid(): bool
    {
        return $this->subscribers_status === 'paid';
    }

    /**
     * Adds the user to the course's students. Returns false when they were already enrolled.
     */
    public function enroll(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $subscriber = Subscribers::firstOrCreate(['user_id' => $user->id, 'courses_id' => $this->id]);

            if ($subscriber->wasRecentlyCreated) {
                $this->increment('subscribers');
                user_activities::create(['user_id' => $user->id, 'courses_id' => $this->id]);
            }

            if (! $user->hasRole('student') && Role::where('name', 'student')->exists()) {
                $user->assignRole('student');
            }

            return $subscriber->wasRecentlyCreated;
        });
    }

    /**
     * Keeps the lesson, video and quiz counters on the course in step with its content.
     */
    public function refreshLessonCounts(): void
    {
        $lessons = Content::where('courses_id', $this->id)->lessons();

        $this->update([
            'count_lessons' => (clone $lessons)->count(),
            'count_videos' => (clone $lessons)->where('type', 'video')->count(),
            'count_tests' => (clone $lessons)->where('type', 'quiz')->count(),
        ]);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }

    public function hasAssistant(?User $user): bool
    {
        return $user !== null && $this->assistants()->whereKey($user->id)->exists();
    }

    public function hasSubscriber(?User $user): bool
    {
        return $user !== null && Subscribers::where('user_id', $user->id)->where('courses_id', $this->id)->exists();
    }

    /**
     * Course staff: the teacher, its assistants and the admins.
     */
    public function isStaff(?User $user): bool
    {
        return $user !== null && ($this->isOwnedBy($user) || $user->hasRole('admin') || $this->hasAssistant($user));
    }

    /**
     * Who may open the lessons: the staff and the subscribers of a published course.
     */
    public function canBeLearnedBy(?User $user): bool
    {
        return $this->isStaff($user) || ($this->isPublished() && $this->hasSubscriber($user));
    }

    /**
     * Who may see the course page: everyone once published, otherwise only the staff and existing subscribers.
     */
    public function isVisibleTo(?User $user): bool
    {
        return $this->isPublished() || $this->isStaff($user) || $this->hasSubscriber($user);
    }

    /**
     * Find a course by its title in any language, since links carry the title the visitor sees.
     *
     * @param  Builder<Courses>  $query
     */
    public function scopeTitled(Builder $query, ?string $title): void
    {
        $query->where(fn (Builder $inner) => $inner->where('title', $title)->orWhere('translations->ar->title', $title));
    }
}
