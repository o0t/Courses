<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase C of the platform structure: lesson completion, quizzes and coding exercises.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'content_id']);
            $table->index(['user_id', 'course_id']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->unsignedSmallInteger('score');
            $table->unsignedSmallInteger('total');
            $table->json('answers');
            $table->timestamps();
            $table->index(['user_id', 'content_id']);
        });

        Schema::table('contents', function (Blueprint $table) {
            $table->string('type', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->enum('type', ['video', 'file', 'txt'])->nullable()->change();
        });

        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('lesson_completions');
    }
};
