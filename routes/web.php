<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;


Route::get('/verify/{token}', [UserController::class, 'verifyEmail'])->name('verify.email');

Route::get('/', function () {
    return view('welcome');
});
