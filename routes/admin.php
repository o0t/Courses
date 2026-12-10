<?php

use Illuminate\Support\Facades\Route;
use jeremykenedy\LaravelLogger\App\Http\Controllers\LaravelLoggerController;
use jeremykenedy\LaravelLogger\App\Http\Middleware\ValidateActivityFilters;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| The activity log from jeremykenedy/laravel-logger, limited to admins.
| The package's own routes are turned off in config/laravel-logger.php.
|
*/

Route::middleware(['auth', 'activity', 'role:admin'])->prefix('activity')->group(function (): void {
    Route::get('/', [LaravelLoggerController::class, 'showAccessLog'])->middleware(ValidateActivityFilters::class)->name('activity');
    Route::get('/cleared', [LaravelLoggerController::class, 'showClearedActivityLog'])->middleware(ValidateActivityFilters::class)->name('cleared');
    Route::get('/log/{id}', [LaravelLoggerController::class, 'showAccessLogEntry'])->middleware(ValidateActivityFilters::class);
    Route::get('/cleared/log/{id}', [LaravelLoggerController::class, 'showClearedAccessLogEntry'])->middleware(ValidateActivityFilters::class);
    Route::delete('/clear-activity', [LaravelLoggerController::class, 'clearActivityLog'])->name('clear-activity');
    Route::delete('/destroy-activity', [LaravelLoggerController::class, 'destroyActivityLog'])->name('destroy-activity');
    Route::post('/restore-log', [LaravelLoggerController::class, 'restoreClearedActivityLog'])->name('restore-activity');
    Route::post('/live-search', [LaravelLoggerController::class, 'liveSearch'])->name('liveSearch');
    Route::get('/export', [LaravelLoggerController::class, 'exportActivityLog'])->middleware(ValidateActivityFilters::class)->name('export-activity');
});
