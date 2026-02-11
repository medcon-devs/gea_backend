<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Doctor\UserController;


Route::get('/verify/{token}', [UserController::class, 'verifyEmail'])->name('verify.email');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/debug-cloudinary-config', function () {
    return response()->json([
        'cloudinary_config' => config('cloudinary'),
        'cloud_url'         => config('cloudinary.cloud_url'),
    ]);
});

Route::get('/debug-cloudinary-disk', function () {
    return response()->json([
        'disk' => config('filesystems.disks.cloudinary'),
    ]);
});