<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\PathController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\HideInDemo;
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
| The public demo hides it and shows the sample log at admin/activity-log.
|
*/

Route::middleware(['auth', HideInDemo::class, 'activity', 'role:admin'])->prefix('activity')->group(function (): void {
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

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('activity-log', ActivityLogController::class)->name('activity');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
    Route::put('users/{user}/suspension', [UserController::class, 'toggleSuspension'])->name('users.suspension');

    Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
    Route::put('courses/{course}/status', [CourseController::class, 'updateStatus'])->name('courses.status');
    Route::put('courses/{course}/approve', [CourseController::class, 'approve'])->name('courses.approve');
    Route::put('courses/{course}/reject', [CourseController::class, 'reject'])->name('courses.reject');

    Route::get('categories', [TagController::class, 'index'])->name('tags.index');
    Route::post('categories', [TagController::class, 'store'])->name('tags.store');
    Route::put('categories/{tag}', [TagController::class, 'update'])->name('tags.update');
    Route::delete('categories/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

    Route::resource('paths', PathController::class)->except('show');

    Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
    Route::put('testimonials/{testimonial}/feature', [TestimonialController::class, 'toggle'])->name('testimonials.feature');
    Route::delete('testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');

    Route::get('revenue', [FinanceController::class, 'revenue'])->name('finance.revenue');
    Route::put('orders/{order}/refund', [FinanceController::class, 'refund'])->name('finance.refund');
    Route::get('coupons', [FinanceController::class, 'coupons'])->name('coupons.index');
    Route::post('coupons', [FinanceController::class, 'storeCoupon'])->name('coupons.store');
    Route::put('coupons/{coupon}', [FinanceController::class, 'toggleCoupon'])->name('coupons.toggle');
    Route::delete('coupons/{coupon}', [FinanceController::class, 'destroyCoupon'])->name('coupons.destroy');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::post('reports/{report}/reply', [ReportController::class, 'reply'])->name('reports.reply');
    Route::put('reports/{report}/toggle', [ReportController::class, 'toggle'])->name('reports.toggle');
    Route::get('reports/{report}/attachment', [ReportController::class, 'attachment'])->name('reports.attachment');
});
