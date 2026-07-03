<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Doctor\CategoryController;
use App\Http\Controllers\Api\Doctor\UserController;
use App\Http\Controllers\Api\Doctor\FacultyController;
use App\Http\Controllers\Api\Doctor\Courses\CourseController;
use App\Http\Controllers\Api\Doctor\Courses\ModuleController;
use App\Http\Controllers\Api\Doctor\Courses\QuizController;
use App\Http\Controllers\Api\Doctor\MythbusterController;
use App\Http\Controllers\Api\Doctor\ReelController;
use App\Http\Controllers\Api\Doctor\RadarController;
use App\Http\Controllers\Api\Doctor\Courses\CertificateController;
use App\Http\Controllers\Api\Doctor\Courses\UserCourseController;
use App\Http\Controllers\Api\Doctor\Courses\CourseActionsController;
use App\Http\Controllers\Api\Doctor\Lives\GeaLiveController;
use App\Http\Controllers\Api\Doctor\HomeController;
use App\Http\Controllers\Api\ContactUsController;
use App\Http\Controllers\Api\Doctor\Lives\GeaLiveRegistrationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\Doctor\Lives\GeaLiveRegistrationQuestionController;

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
        Route::post('contact-us', [ContactUsController::class, 'store']);
        Route::get('home', [HomeController::class, 'indexH']);
        Route::get('reels', [ReelController::class, 'index']);



        Route::get('mythbusters', [MythbusterController::class, 'index']);
        Route::get('mythbusters/{id}', [MythbusterController::class, 'show']);
        Route::get('mythbusters-cats', [MythbusterController::class, 'CatsMyth']);


        Route::get('radars', [RadarController::class, 'index']);
        Route::get('radars/{id}', [RadarController::class, 'show']);
        Route::get('radars-cats', [RadarController::class, 'RadarsCats']);



        
    });


Route::prefix('doctor')
    ->middleware(['jwt', 'dashboard:doctor'])
    ->group(function () {
        // protected doctor APIs...
        Route::post('update', [UserController::class, 'update']);

        Route::get('faculties', [FacultyController::class, 'index']);
        Route::get('categories', [CategoryController::class, 'index']);
        Route::get('courses', [CourseController::class, 'index']);
        Route::get('courses/{id}', [CourseController::class, 'showDetails']);

        Route::post('modules/by-course', [ModuleController::class, 'indexByCourse']);
        Route::post('quizes/by-course', [QuizController::class, 'indexByCourse']);

        Route::get('course-categories', [CategoryController::class, 'usedInCourses']);


        

        Route::post('user-courses/{userCourse}/generate-certificate', [CertificateController::class, 'generateAndSend']);
        Route::post('user-courses', [UserCourseController::class, 'store']);
        Route::put('user-courses/{userCourse}', [UserCourseController::class, 'update']);
        Route::get('my-courses', [UserCourseController::class, 'myCourses']);
        Route::get('all-courses', [CourseController::class, 'allCourses']);
        Route::get('enrolled-courses', [CourseController::class, 'enrolledCourses']);
        Route::get('completed-courses', [CourseController::class, 'completedCourses']);
        Route::get('bookmarked-courses', [CourseController::class, 'bookmarkedCourses']);

        Route::post('quizes/{id}/complete', [QuizController::class, 'complete']);

        Route::post('enroll-course/{course}', [CourseActionsController::class, 'enroll']);
        Route::post('start-course/{course}', [CourseActionsController::class, 'start']);
        Route::post('complete-module/{course}', [CourseActionsController::class, 'completeModule']);
        Route::post('submit-quiz/{course}', [CourseActionsController::class, 'submitQuizAndGetCertificate']);
        Route::post('bookmark-course/{course}', [CourseActionsController::class, 'toggleBookmark']);



        Route::get('my-certificates', [CertificateController::class, 'myCertificates']);



        Route::post('lives/{id}/register', [GeaLiveRegistrationController::class, 'register']);
        Route::get('my/live-registrations', [GeaLiveRegistrationController::class, 'myRegistrations']);
        Route::get('lives', [GeaLiveController::class, 'getAllForDoctors']);

        Route::get('lives/{id}/show', [GeaLiveController::class, 'showForDoctor']);

       
        Route::get('layout', [HomeController::class, 'layout']);


        Route::get('notifications', [NotificationController::class, 'getnotifys']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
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

        Route::post('courses/{courseId}/certificate', [CertificateController::class, 'upsert']);
        Route::put('courses/{courseId}/certificate', [CertificateController::class, 'upsert']);
        Route::put('courses/{courseId}/certificate/layout', [CertificateController::class, 'updateLayout']);
        Route::delete('/courses/{courseId}/certificate', [CertificateController::class, 'destroy']);


        Route::apiResource('modules', ModuleController::class);
        Route::post('modules-update/{id}', [ModuleController::class, 'updateById']);
        Route::post('modules/by-course', [ModuleController::class, 'indexByCourse']);

        Route::apiResource('quizes', QuizController::class);
        Route::post('quizes/bulk', [QuizController::class, 'storeBulk']);
        Route::post('quizes-update/{id}', [QuizController::class, 'updateById']);
        Route::post('quizes/by-course', [QuizController::class, 'indexByCourse']);

        Route::apiResource('mythbusters', MythbusterController::class);
        Route::post('mythbusters/{id}', [MythbusterController::class, 'updatenew']);
        Route::apiResource('reels', ReelController::class);

        Route::post('reels/{id}', [ReelController::class, 'updatenew']);



        Route::apiResource('radars', RadarController::class);
        Route::post('radars-update/{id}', [RadarController::class, 'updateById']);
        Route::get('radars-cats', [RadarController::class, 'RadarsCats']);


        Route::post('lives', [GeaLiveController::class, 'store']);
        Route::post('lives-update/{id}', [GeaLiveController::class, 'update']);
        Route::delete('lives/{id}', [GeaLiveController::class, 'destroy']);

        Route::post('lives/{id}/benefits', [GeaLiveController::class, 'upsertBenefits']);
        Route::post('lives/{id}/faculties', [GeaLiveController::class, 'upsertFaculties']);


        Route::get('lives', [GeaLiveController::class, 'index']);
        Route::get('lives/{id}', [GeaLiveController::class, 'show']);

        Route::post('lives/{id}/recordings', [GeaLiveController::class, 'upsertRecordings']);
        Route::delete('lives/{liveId}/recordings/{recordingId}', [GeaLiveController::class, 'deleteRecording']);
        Route::post('notifications/send', [NotificationController::class, 'send']);


        Route::get('lives/{liveId}/registration-questions', [GeaLiveRegistrationQuestionController::class, 'indexById']);
        // Route::get('lives/{liveId}/registration-questions/public', [GeaLiveRegistrationQuestionController::class, 'publicList']);

        Route::post('lives/{liveId}/registration-questions', [GeaLiveRegistrationQuestionController::class, 'store']);
        Route::patch('lives/{liveId}/registration-questions/{questionId}', [GeaLiveRegistrationQuestionController::class, 'update']);
        Route::delete('lives/{liveId}/registration-questions/{questionId}', [GeaLiveRegistrationQuestionController::class, 'destroy']);

        Route::post('lives/{liveId}/registration-questions/bulk', [GeaLiveRegistrationQuestionController::class, 'bulkUpsert']);
    });



Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});


Route::middleware('auth:api')->group(function () {
    Route::get('/user/email', [UserController::class, 'getUserEmail']);
    Route::post('/user/update-password', [UserController::class, 'updatePassword']);
    // Add all token-protected routes here
});
