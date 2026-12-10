<?php

use App\Http\Controllers\Report\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Report Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->prefix('report')->group(function (): void {
    Route::get('/', [UserController::class, 'index'])->name('report');
    Route::post('/', [UserController::class, 'store'])->middleware('throttle:5,1')->name('report.store');
});
