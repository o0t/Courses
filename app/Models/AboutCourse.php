<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AboutCourse extends Model
{
    use HasTranslations;

    /**
     * Text shown in the visitor's language.
     *
     * @var list<string>
     */
    protected array $translatable = ['course_information', 'learn_course', 'benefits_course', 'recommended_course', 'practical_projects'];

    use HasFactory;

    protected $guarded = [];

    public function Courses()
    {
        return $this->belongsTo(Courses::class, 'course_id', 'id');
    }

    protected function casts(): array
    {
        return [
            'practical_projects' => 'array',
        ];
    }
}
