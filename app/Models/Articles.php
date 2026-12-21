<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Articles extends Model
{
    use HasTranslations, Searchable;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['name', 'title', 'article'];

    /**
     * What the site search looks in.
     *
     * @var list<string>
     */
    protected array $searchable = ['title', 'name', 'article'];

    use HasFactory;

    protected $guarded = [];

    public function User()
    {
        return $this->belongsTo(User::class);
    }

    public function courses(): BelongsTo
    {
        return $this->belongsTo(Courses::class, 'courses_id', 'id');
    }

    /**
     * Public URL of an uploaded image: a file in public/projects_img, or the S3 image route.
     */
    public static function imageUrl(?string $name): string
    {
        if (! $name || $name === 'articles.png') {
            return asset('projects_img/articles.png');
        }

        return config('app.storage_type_data') === 'S3'
            ? route('articles.images', $name)
            : asset('projects_img/'.$name);
    }
}
