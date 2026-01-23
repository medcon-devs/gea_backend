<?php

use Illuminate\Auth\AuthenticationException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'dashboard' => \App\Http\Middleware\EnsureDashboardAccess::class,
            'jwt'       => \App\Http\Middleware\JwtAuthenticate::class,  
            // (optional) if you also created a specific doctor-only middleware:
            // 'doctor' => \App\Http\Middleware\EnsureUserIsDoctor::class,
        ]);
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // ✅ Force JSON when token is missing or user unauthenticated
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token is missing or invalid.'
                ], 401);
            }
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // ✅ Handle default Laravel auth failures
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired token. Please log in again.'
                ], 401);
            }
        });

        // ✅ Handle JWT-specific exceptions
        $exceptions->render(function (TokenExpiredException $e, $request) {
            return response()->json(['success' => false, 'message' => 'Token has expired'], 401);
        });

        $exceptions->render(function (TokenInvalidException $e, $request) {
            return response()->json(['success' => false, 'message' => 'Invalid token'], 401);
        });

        $exceptions->render(function (JWTException $e, $request) {
            return response()->json(['success' => false, 'message' => 'Token missing or invalid'], 401);
        });
    })
    ->create();
