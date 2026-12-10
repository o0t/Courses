<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    protected $fillable = ['user_id', 'title', 'description', 'attachment', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
