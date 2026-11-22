<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // web: __DIR__.'/../routes/web.php',
        // api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function()
        {
            Route::middleware('api')
                ->prefix('api/v1')
                ->group(__DIR__ . "/../routes/api_v1.php");

            // Route::middleware('api')
            //     ->prefix('api/v2')
            //     ->group(__DIR__ . "/../routes/api_v2.php");
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never echo secrets back in validation redirects or exception context.
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'token', 'api_key']);

        // One 404 body for every missing record; never leak model class names.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($exception->getPrevious() instanceof ModelNotFoundException && ($request->is('api/*') || $request->expectsJson())) {
                return response()->json(['message' => 'Record not found.'], 404);
            }

            return null;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
