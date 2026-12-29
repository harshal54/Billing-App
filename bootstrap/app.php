<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\AuthenticateApi;
use App\Http\Middleware\CheckUserStatus;
use App\Http\Middleware\IsSubscribed;
use App\Http\Middleware\PreventBackHistory;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(function () {
        // Define API Routes
        Route::prefix('api')->group(function () {
            // API v1 routes
            Route::prefix('v1')->group(function () {
                require base_path('routes/api_v1.php');
            });

            // API v2 routes
            Route::prefix('v2')->group(function () {
                require base_path('routes/api_v2.php');
            });

            // API v3 routes (multi billing emails, bill photos, S3 PDFs, INVOICE names, new Gemini prompt)
            Route::prefix('v3')->group(function () {
                require base_path('routes/api_v3.php');
            });
        });

        // Define Web Routes
        Route::middleware(['web'])->group(function () {
            require base_path('routes/web.php');
        });

        // Define Console Routes
        require base_path('routes/console.php');

        // Health Check Route
        Route::get('/up', fn() => response('OK', 200));
    })
    ->withMiddleware(function (Middleware $middleware) {
        // Register all middleware aliases in ONE array
        $middleware->alias([
            'check.user.status' => CheckUserStatus::class,
            'check.user.subscribe' => IsSubscribed::class,
            'prevent-back-history' => PreventBackHistory::class,
            'ApiAuthMiddleware' => AuthenticateApi::class,
            'auth' => \App\Http\Middleware\Authenticate::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();