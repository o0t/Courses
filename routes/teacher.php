<?php

use App\Http\Controllers\Teacher\Content\ContentController;
use App\Http\Controllers\Teacher\Content\ContentManagementController;
use App\Http\Controllers\Teacher\Content\InteractiveLessonController;
use App\Http\Controllers\Teacher\Course\AssistantController;
use App\Http\Controllers\Teacher\Course\CourseInfoController;
use App\Http\Controllers\Teacher\Course\ManagementController;
use App\Http\Controllers\Teacher\Course\TranslationController;
use App\Http\Controllers\Teacher\EarningsController;
use App\Http\Controllers\Teacher\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Teacher Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:teacher|assistant|admin'])->prefix('teacher')->group(function (): void {
    Route::get('reviews', [ReviewController::class, 'index'])->name('teacher.reviews');
    Route::put('reviews/projects/{submission}', [ReviewController::class, 'review'])->name('teacher.reviews.project');
});

Route::middleware(['auth', 'role_or_permission:teacher|admin'])->prefix('teacher')->group(function (): void {
    Route::get('courses/home', [ManagementController::class, 'index'])->name('teacher.courses.home');
    Route::get('earnings', EarningsController::class)->name('teacher.earnings');

    Route::prefix('course')->group(function (): void {
        Route::post('/create', [ManagementController::class, 'CreateCourse'])->name('teacher.course.create');
        Route::post('/{url}/submit', [ManagementController::class, 'submitForReview'])->name('teacher.course.submit');
        Route::post('/{url}/assistants', [AssistantController::class, 'store'])->name('teacher.course.assistants.store');
        Route::delete('/{url}/assistants/{user}', [AssistantController::class, 'destroy'])->name('teacher.course.assistants.destroy');

        Route::get('/{url}/settings', [ManagementController::class, 'CourseSettings'])->name('teacher.course.settings');
        Route::post('/{url}/settings', [ManagementController::class, 'CourseSettingsUpdate'])->name('teacher.course.settings.update');
        Route::put('/{url}/pricing', [ManagementController::class, 'updatePricing'])->name('teacher.course.pricing');

        Route::get('/{url}/content/settings', [ManagementController::class, 'CourseDisplayInformation'])->name('teacher.course.display');
        Route::post('/{id}/content/settings', [ManagementController::class, 'CourseDisplayInformationUpdate'])->name('teacher.course.display.update');

        Route::prefix('contents')->group(function (): void {
            Route::get('/{url}/content', [ContentManagementController::class, 'index'])->name('teacher.course.contents.home');
            Route::post('/{url}/content/create', [ContentController::class, 'store'])->name('teacher.course.contents.create');
            Route::get('/{content}/content/edit', [ContentController::class, 'edit'])->name('teacher.course.contents.edit');
            Route::get('/{url}/interactive/{type}/create', [InteractiveLessonController::class, 'create'])->whereIn('type', ['quiz', 'exercise'])->name('teacher.course.interactive.create');
            Route::post('/{url}/interactive/{type}', [InteractiveLessonController::class, 'store'])->whereIn('type', ['quiz', 'exercise'])->name('teacher.course.interactive.store');
            Route::get('/{content}/interactive/edit', [InteractiveLessonController::class, 'edit'])->name('teacher.course.interactive.edit');
            Route::put('/{content}/interactive', [InteractiveLessonController::class, 'update'])->name('teacher.course.interactive.update');
            Route::put('/{content}/content', [ContentController::class, 'update'])->name('teacher.course.contents.update');
            Route::delete('/{content}/content', [ContentController::class, 'destroy'])->name('teacher.course.contents.delete');
            Route::post('/{content}/content/move/{direction}', [ContentController::class, 'move'])
                ->whereIn('direction', ['up', 'down'])
                ->name('teacher.course.contents.move');
        });

        Route::get('/{url}/home', [CourseInfoController::class, 'CourseInfoPage'])->name('teacher.course.info');
        Route::get('/{url}/translations', [TranslationController::class, 'edit'])->name('teacher.course.translations');
        Route::put('/{url}/translations', [TranslationController::class, 'update'])->name('teacher.course.translations.update');
        Route::get('/{url}/analytics', [CourseInfoController::class, 'analytics'])->name('teacher.course.analytics');
        Route::get('/Student_Interaction/{url}', [CourseInfoController::class, 'StudentInteraction'])->name('StudentInteraction');
    });
});
