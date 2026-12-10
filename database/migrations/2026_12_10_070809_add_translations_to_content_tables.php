<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables whose text is shown in the visitor's language.
     *
     * @var list<string>
     */
    private array $tables = [
        'users', 'courses', 'about_courses', 'contents', 'learning_paths', 'testimonials',
        'comments', 'articles', 'projects', 'reports', 'notes', 'project_submissions',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->json('translations')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('translations');
            });
        }
    }
};
