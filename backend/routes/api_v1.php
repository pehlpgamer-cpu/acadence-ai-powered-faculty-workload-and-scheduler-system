<?php

use App\Http\Controllers\Api\V1\BuildingController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\WorkloadScheduleController;
use Dedoc\Scramble\Scramble;

// Scramble::registerUiRoute(path: 'docs/v1', api: 'v1');
// Scramble::registerJsonSpecificationRoute(path: 'docs/v1.json', api: 'v1');

Route::get('/up', function () {
    return response()->json(['api_status' => 'up'], 200);
});

// Public routes: no token needed
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});


// Protected routes: the auth:api middleware rejects requests without a valid token (401)
Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
});

Route::apiResource('buildings', BuildingController::class);
Route::apiResource('workload_schedule', WorkloadScheduleController::class);

