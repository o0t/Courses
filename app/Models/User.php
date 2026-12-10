<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasTranslations;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['first_name', 'last_name', 'about'];

    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * Courses where this user helps the teacher as a teaching assistant.
     */
    public function assistedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Courses::class, 'course_assistants', 'user_id', 'course_id')->withTimestamps();
    }

    /**
     * Where this user lands after signing in: the main page for their role.
     */
    public function dashboardUrl(): string
    {
        return match (true) {
            $this->hasRole('admin') => route('admin.dashboard'),
            $this->hasRole('teacher') => route('teacher.courses.home'),
            $this->hasRole('assistant') => route('teacher.reviews'),
            default => route('home'),
        };
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function Courses()
    {
        return $this->hasMany(Courses::class, 'user_id', 'id');
    }

    public function Subscribers()
    {
        return $this->hasMany(Subscribers::class, 'user_id', 'id');
    }

    public function Comments()
    {
        return $this->hasMany(Comments::class, 'user_id', 'id');
    }

    public function Likes()
    {
        return $this->hasMany(Likes::class, 'user_id', 'id');
    }

    public function hasLiked($contentId)
    {
        return $this->Likes()->where('content_id', $contentId)->exists();
    }

    public function Archive()
    {
        return $this->hasMany(Archive::class, 'user_id', 'id');
    }

    public function hasArchive($contentId)
    {
        return $this->Archive()->where('content_id', $contentId)->exists();
    }

    public function Note()
    {
        return $this->hasMany(Note::class, 'user_id', 'id');
    }

    public function hasNote($contentId)
    {
        return $this->Note()->where('content_id', $contentId)->exists();
    }

    public function ShowNote($contentId)
    {
        return $this->Note()->where('content_id', $contentId)->first();
    }

    public function Likes_comments()
    {
        return $this->hasMany(Likes_comments::class, 'user_id', 'id');
    }

    public function hasLikes_comments($contentId, $commentId)
    {
        return $this->Likes_comments()->where('content_id', $contentId)->where('comment_id', $commentId)->exists();
    }

    public function Projects()
    {
        return $this->hasMany(Projects::class, 'user_id', 'id');
    }

    public function Articles()
    {
        return $this->hasMany(Articles::class, 'user_id', 'id');
    }
}
