<?php

use App\Http\Controllers\Account\ActivityController;
use App\Http\Controllers\Account\SessionController;
use App\Http\Controllers\Account\Settings;
use App\Http\Controllers\Payments\InvoiceController;
use App\Http\Controllers\Student\SubmissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => ['auth'], 'prefix' => 'account'], function () {

    // Profile
    Route::get('/settings', [Settings::class, 'MyAccount'])->name('account.settings');
    Route::put('/settings', [Settings::class, 'UpdateAccount'])->name('account.settings.update');
    Route::get('/courses', [Settings::class, 'MyCourses'])->name('account.courses');
    Route::get('/activity', ActivityController::class)->name('account.activity');
    Route::get('/projects', [SubmissionController::class, 'index'])->name('account.projects');
    Route::post('/projects', [SubmissionController::class, 'store'])->middleware('throttle:10,1')->name('account.projects.store');
    Route::put('/projects/{submission}', [SubmissionController::class, 'resubmit'])->name('account.projects.resubmit');
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('account.invoices');
    Route::get('/invoices/{order:number}', [InvoiceController::class, 'show'])->name('account.invoices.show');
    Route::get('/sessions', [SessionController::class, 'index'])->name('account.sessions');
    Route::delete('/sessions', [SessionController::class, 'destroyOthers'])->name('account.sessions.destroy');
    Route::get('/certificates', [SubmissionController::class, 'certificates'])->name('account.certificates');

});
