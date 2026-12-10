<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase B of the platform structure: learning paths, testimonials, course language and practical projects.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_paths', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('icon')->default('bx-git-branch');
            $table->string('color')->default('blue');
            $table->enum('level', ['beginner', 'intermediate', 'professional', 'all'])->default('all');
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('learning_path_course', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_path_id')->constrained('learning_paths')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->unique(['learning_path_id', 'course_id']);
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('body');
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->string('language', 50)->nullable()->after('level')->index();
        });

        Schema::table('about_courses', function (Blueprint $table) {
            $table->json('practical_projects')->nullable()->after('benefits_course');
        });
    }

    public function down(): void
    {
        Schema::table('about_courses', fn (Blueprint $table) => $table->dropColumn('practical_projects'));
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['language']);
            $table->dropColumn('language');
        });
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('learning_path_course');
        Schema::dropIfExists('learning_paths');
    }
};
