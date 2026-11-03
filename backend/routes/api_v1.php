<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BuildingController;
use App\Http\Controllers\Api\V1\CollegeSectionController;
use App\Http\Controllers\Api\V1\CourseController;

use App\Http\Controllers\Api\V1\GenderController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\RoomTypeController;

use App\Http\Controllers\Api\V1\UserController;

use App\Http\Controllers\Api\V1\WorkloadScheduleController;
use App\Http\Controllers\Api\V1\WorkloadTypeController;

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
Route::apiResource('buildings', BuildingController::class);
Route::apiResource('genders', GenderController::class);
Route::apiResource('roles', RoleController::class);
Route::apiResource('workload-types', WorkloadTypeController::class)->parameters(['workload-types' => 'workloadType']);
Route::apiResource('room-types', RoomTypeController::class)->parameters(['room-types' => 'roomType']);
Route::apiResource('courses', CourseController::class);
Route::apiResource('college-sections', CollegeSectionController::class)->parameters(['college-sections' => 'collegeSection']);

Route::apiResource('rooms', RoomController::class);
Route::apiResource('users', UserController::class);
Route::apiResource('workload-schedules', WorkloadScheduleController::class)->parameters(['workload-schedules' => 'workloadSchedule']);
