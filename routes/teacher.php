<?php

use App\Http\Controllers\Content\Server\ServerContentController;
use App\Http\Controllers\Teacher\Content\ContentManagementController;
use App\Http\Controllers\Teacher\Course\CourseInfoController;
use App\Http\Controllers\Teacher\Course\ManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Teacher Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role_or_permission:teacher'])->prefix('teacher')->group(function (): void {
    Route::get('courses/home', [ManagementController::class, 'index'])->name('teacher.courses.home');

    Route::prefix('course')->group(function (): void {
        Route::post('/create', [ManagementController::class, 'CreateCourse'])->name('teacher.course.create');

        Route::get('/{url}/settings', [ManagementController::class, 'CourseSettings'])->name('teacher.course.settings');
        Route::post('/{url}/settings', [ManagementController::class, 'CourseSettingsUpdate'])->name('teacher.course.settings.update');

        Route::get('/{url}/content/settings', [ManagementController::class, 'CourseDisplayInformation'])->name('teacher.course.display');
        Route::post('/{id}/content/settings', [ManagementController::class, 'CourseDisplayInformationUpdate'])->name('teacher.course.display.update');

        Route::prefix('contents')->group(function (): void {
            Route::get('/{url}/content', [ContentManagementController::class, 'index'])->name('teacher.course.contents.home');

            // S3 content routes are not written yet (phase 6); until then only SERVER storage has them.
            if (config('app.storage_type_data') !== 'S3') {
                Route::post('/{url}/content/create', [ServerContentController::class, 'CreateContent'])->name('teacher.course.contents.create');
                Route::get('/{id}/content/edit', [ServerContentController::class, 'EditContent'])->name('teacher.course.contents.edit');
                Route::get('/{id}/content/delete', [ServerContentController::class, 'DeleteContent'])->name('teacher.course.contents.delete');
            }
        });

        Route::get('/{url}/home', [CourseInfoController::class, 'CourseInfoPage'])->name('teacher.course.info');
        Route::get('/Student_Interaction/{url}', [CourseInfoController::class, 'StudentInteraction'])->name('StudentInteraction');
    });
});
