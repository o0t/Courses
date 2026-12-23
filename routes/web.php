<?php

use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Courses\ContentFileController;
use App\Http\Controllers\Courses\SubscribeController;
use App\Http\Controllers\Courses\ViewCoursesController;
use App\Http\Controllers\General\CatalogController;
use App\Http\Controllers\General\CertificateController;
use App\Http\Controllers\General\PagesController;
use App\Http\Controllers\General\SearchController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Payments\CheckoutController;
use App\Http\Middleware\Localization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Public pages. Student, teacher, account, report and admin routes live in
| their own files and are registered in bootstrap/app.php.
|
*/

Route::get('/', [PagesController::class, 'index'])->name('index');

Route::get('search', [SearchController::class, 'index'])->middleware('throttle:60,1')->name('search');
Route::get('search/suggestions', [SearchController::class, 'suggestions'])->middleware('throttle:120,1')->name('search.suggestions');

Route::get('courses', [CatalogController::class, 'courses'])->name('courses.catalog');
Route::get('paths', [CatalogController::class, 'paths'])->name('paths.index');
Route::get('paths/{path}', [CatalogController::class, 'path'])->name('paths.show');

Route::get('certificates/verify', [CertificateController::class, 'verify'])->middleware('throttle:30,1')->name('certificates.verify');
Route::get('certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');

Route::prefix('category')->group(function (): void {
    Route::get('{category}', [PagesController::class, 'category'])->name('category');
    Route::get('{category}/courses/latest', [PagesController::class, 'LatestCategoryCourses'])->name('category.courses.latest');
    Route::get('{category}/courses/oldest', [PagesController::class, 'OldestCategoryCourses'])->name('category.courses.oldest');
});

Route::prefix('course')->group(function (): void {
    Route::get('{title}', [ViewCoursesController::class, 'index'])->name('course.view');
    Route::post('{title}/subscribe', [SubscribeController::class, 'subscribe'])->name('course.subscribe');
    Route::get('{title}/checkout', [CheckoutController::class, 'show'])->middleware('auth')->name('checkout.show');
    Route::post('{title}/checkout', [CheckoutController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('checkout.store');
    Route::get('{url}/introductory-video', [ContentFileController::class, 'introVideo'])->name('course.introductory_video');
});

Route::prefix('projects')->group(function (): void {
    Route::get('/', [PagesController::class, 'Projects'])->name('projects.home');
    Route::get('images/{name}', [PagesController::class, 'ProjectImages'])->name('projects.images');
    Route::get('{token}/details', [PagesController::class, 'ProjectDetails'])->name('projects.details');
});

Route::prefix('articles')->group(function (): void {
    Route::get('/', [PagesController::class, 'Articles'])->name('articles.home');
    Route::get('images/{name}', [PagesController::class, 'ArticleImages'])->name('articles.images');
    Route::get('{token}/details', [PagesController::class, 'ArticleDetails'])->name('articles.details');
});

Route::get('lan/{locale}', function (string $locale) {
    if (in_array($locale, Localization::LOCALES, true)) {
        session()->put('locale', $locale);
    }

    // The previous page may be another site, such as LinkedIn, so only pages of this site are returned to.
    $previous = Str::before(url()->previous(), '?lang=');

    return redirect()->to(Str::startsWith($previous, url('/').'/') ? $previous : route('index'));
})->name('lan');

Auth::routes(['register' => false, 'reset' => false, 'confirm' => false, 'verify' => false]);

Route::post('demo/{account}', DemoLoginController::class)->middleware('throttle:30,1')->name('demo.login');

Route::get('/home', [HomeController::class, 'index'])->name('home');
