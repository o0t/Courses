<?php

use App\Http\Controllers\Courses\ContentFileController;
use App\Http\Controllers\Courses\ViewContentController;
use App\Http\Controllers\Student\ArticleController;
use App\Http\Controllers\Student\CommentsController;
use App\Http\Controllers\Student\LessonProgressController;
use App\Http\Controllers\Student\ProjectController;
use App\Http\Controllers\Student\StudentInteractions;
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
Route::group(['prefix' => 'course'], function () {

    Route::get('{title}/content', [ViewContentController::class, 'index'])->name('course.content');
    Route::get('{title}/content/{token}', [ViewContentController::class, 'Get_Content_From_Token'])->name('course.content.get');

    Route::get('{title}/content/{token}/next', [ViewContentController::class, 'NextPage'])->name('course.content.next');
    Route::get('{title}/content/{token}/previous', [ViewContentController::class, 'PreviousPage'])->name('course.content.previous');
    Route::get('{title}/content/{token}/file', [ContentFileController::class, 'lesson'])->middleware('auth')->name('course.content.file');
    Route::post('{title}/content/{token}/complete', [LessonProgressController::class, 'complete'])->middleware('throttle:60,1')->name('course.content.complete');
    Route::post('{title}/content/{token}/quiz', [LessonProgressController::class, 'submitQuiz'])->middleware('throttle:20,1')->name('course.content.quiz');
    Route::post('{title}/content/{token}/exercise', [LessonProgressController::class, 'solveExercise'])->middleware('throttle:30,1')->name('course.content.exercise');

});

Route::group(['prefix' => 'content'], function () {

    // Comment
    Route::post('{token}/comment/create', [CommentsController::class, 'CreateComment'])->middleware('throttle:10,1,comments')->name('course.comment.create');
    Route::post('comment/{token}/reply', [CommentsController::class, 'reply'])->middleware(['auth', 'throttle:20,1'])->name('course.comment.reply');
    // Route::post('content/{token}/comment/{token}/reply', [CommentsController::class,'ReplyComment'])->name('course.comment.reply');
    // Like Comment
    Route::post('{content_token}/comment/{id}/like', [StudentInteractions::class, 'LikeComment'])->name('course.comment.like');
    // Like
    Route::post('{token}/like', [StudentInteractions::class, 'LikeContent'])->name('course.content.like');
    // Archive Content
    Route::post('{token}/archive', [StudentInteractions::class, 'ArchiveContent'])->name('course.content.archive');
    // Note Content
    Route::post('{token}/note', [StudentInteractions::class, 'NoteContent'])->name('course.content.note');

});

Route::group(['prefix' => 'project'], function () {

    Route::get('create', [ProjectController::class, 'CreateProjectPage'])->name('project.create.get');
    Route::post('create', [ProjectController::class, 'CreateProject'])->middleware('throttle:5,1,projects')->name('project.create.post');

});

Route::group(['prefix' => 'article'], function () {

    Route::get('create', [ArticleController::class, 'CreateArticlePage'])->name('article.create.get');
    Route::post('create', [ArticleController::class, 'CreateArticle'])->middleware('throttle:5,1,articles')->name('article.create.post');

});
