<?php

use App\Http\Controllers\Api\Admin\CategoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Doctor\UserController;
use App\Http\Controllers\Api\Admin\FacultyController;
use App\Http\Controllers\Api\Admin\CourseController;
use App\Http\Controllers\Api\Admin\ModuleController;
use App\Http\Controllers\Api\Admin\QuizController;
use App\Http\Controllers\Api\Admin\MythbusterController;
use App\Http\Controllers\Api\Admin\ReelController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
| These routes are loaded by the RouteServiceProvider within a group
| which is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('ping', fn() => response()->json(['status' => 'ok']));


Route::group(['prefix' => 'doctor'], function () {
    Route::post('signup', [UserController::class, 'signup']);
    Route::post('login',  [UserController::class, 'login']);
});
Route::post('signup', [UserController::class, 'signup']);
Route::post('login',  [UserController::class, 'login']);

Route::post('/forgot-password', [UserController::class, 'forgotPassword']);
Route::post('/forgot-password1', [UserController::class, 'forgotPasswordLocal']);
Route::get('/verify/{token}', [UserController::class, 'verifyEmail'])->name('verify.email');
Route::get('/resend-verification', [UserController::class, 'resendVerification'])->name('resend.verification');





Route::prefix('patient')
    ->middleware(['jwt', 'dashboard:patient'])
    ->group(function () {
        // protected patient APIs...
    });

Route::prefix('hcp')
    ->middleware(['jwt', 'dashboard:hcp'])
    ->group(function () {
        // protected hcp APIs...
    });







Route::prefix('doctor')
    ->name('doctor.')
    ->group(function () {

        Route::post('signup', [UserController::class, 'signup'])->name('signup');
        Route::post('login',  [UserController::class, 'login'])->name('login');

        Route::post('forgot-password',  [UserController::class, 'forgotPassword'])->name('forgot');
        Route::post('forgot-password1', [UserController::class, 'forgotPasswordLocal'])->name('forgot.local');

        Route::get('verify/{token}', [UserController::class, 'verifyEmail'])->name('verify.email');
        Route::get('resend-verification', [UserController::class, 'resendVerification'])->name('resend.verification');
    });


Route::prefix('doctor')
    ->middleware(['jwt', 'dashboard:doctor'])
    ->group(function () {

        Route::post('/user/update', [UserController::class, 'update']);

        Route::get('faculties', [FacultyController::class, 'index']);
        Route::get('categories', [CategoryController::class, 'index']);
        Route::get('courses', [CourseController::class, 'index']);
        Route::get('courses/{id}', [CourseController::class, 'show']);

        Route::post('modules/by-course', [ModuleController::class, 'indexByCourse']);
        Route::post('quizes/by-course', [QuizController::class, 'indexByCourse']);

        Route::get('course-categories', [CategoryController::class, 'usedInCourses']);
        // protected doctor APIs...
    });

Route::prefix('admin')
    ->middleware(['jwt', 'dashboard:admin'])
    ->group(function () {
        // protected admin APIs...


    });
Route::prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::apiResource('faculties', FacultyController::class);
        Route::post('faculties/{id}', [FacultyController::class, 'updateById']);


        Route::apiResource('categories', CategoryController::class);
        Route::post('categories/{id}', [CategoryController::class, 'updateById']);
        Route::get('course-categories', [CategoryController::class, 'usedInCourses']);

        Route::apiResource('courses', CourseController::class);
        Route::post('courses/{id}', [CourseController::class, 'updateCourse']);
        Route::post('courses/{course}/details', [CourseController::class, 'storeDetails']);
        Route::post('courses/{course}/details-update', [CourseController::class, 'updateCourseDetails']);

        Route::apiResource('modules', ModuleController::class);
        Route::post('modules-update/{id}', [ModuleController::class, 'updateById']);
        Route::post('modules/by-course', [ModuleController::class, 'indexByCourse']);

        Route::apiResource('quizes', QuizController::class);
        Route::post('quizes-update/{id}', [QuizController::class, 'updateById']);
        Route::post('quizes/by-course', [QuizController::class, 'indexByCourse']);


        Route::apiResource('mythbusters', MythbusterController::class);
        Route::post('mythbusters/{id}', [MythbusterController::class, 'updatenew']);
        Route::apiResource('reels', ReelController::class);
        Route::post('reels/{id}', [ReelController::class, 'updatenew']);
    });



Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});


Route::middleware('auth:api')->group(function () {
    Route::get('/user/email', [UserController::class, 'getUserEmail']);
    Route::post('/user/update-password', [UserController::class, 'updatePassword']);
    // Add all token-protected routes here
});
