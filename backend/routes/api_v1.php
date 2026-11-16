<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BuildingController;
use App\Http\Controllers\Api\V1\CollegeSectionController;
use App\Http\Controllers\Api\V1\CourseController;
use App\Http\Controllers\Api\V1\GenderController;
use App\Http\Controllers\Api\V1\ReplaceBuildingController;
use App\Http\Controllers\Api\V1\ReplaceUserController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\RoomTypeController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\WorkloadScheduleController;
use App\Http\Controllers\Api\V1\WorkloadTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/up', function () {
    return response()->json(['api_status' => 'up'], 200);
});

// Public routes: no token needed
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// Protected routes: Sanctum accepts a valid personal access token.
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });

    // buildings
    Route::apiResource('buildings', BuildingController::class)->except('update');
    Route::patch('buildings/{building}', [BuildingController::class, 'update']);
    Route::put('buildings/{building}', [BuildingController::class, 'replace']);

    Route::apiResource('genders', GenderController::class);
    Route::apiResource('roles', RoleController::class);
    Route::apiResource('workload-types', WorkloadTypeController::class);
    Route::apiResource('room-types', RoomTypeController::class);
    Route::apiResource('courses', CourseController::class);
    Route::apiResource('college-sections', CollegeSectionController::class);

    Route::apiResource('rooms', RoomController::class);

    // users
    Route::apiResource('users', UserController::class)->except('update');
    Route::patch('users/{user}', [UserController::class, 'update']);
    Route::put('users/{user}', [UserController::class, 'replace']);
    
    Route::apiResource('workload-schedules', WorkloadScheduleController::class);
});
