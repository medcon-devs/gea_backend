<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;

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

Route::post('signup', [UserController::class, 'signup']);
Route::post('login',  [UserController::class, 'login']);
Route::post('/user/update', [UserController::class, 'update']);
Route::post('/forgot-password', [UserController::class, 'forgotPassword']);
Route::post('/forgot-password1', [UserController::class, 'forgotPasswordLocal']);
Route::get('/verify/{token}', [UserController::class, 'verifyEmail'])->name('verify.email');
Route::get('/resend-verification', [UserController::class, 'resendVerification'])->name('resend.verification');


Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});


Route::middleware('auth:api')->group(function () {
    Route::get('/user/email', [UserController::class, 'getUserEmail']);
    Route::post('/user/update-password',[UserController::class, 'updatePassword']);
    // Add all token-protected routes here
});
