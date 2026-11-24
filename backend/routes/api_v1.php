<?php

use App\Http\Controllers\Api\V1\AcademicTermController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RoleController;
use App\Http\Controllers\Api\V1\Auth\UserController;
use App\Http\Controllers\Api\V1\BuildingController;
use App\Http\Controllers\Api\V1\CollegeSectionController;
use App\Http\Controllers\Api\V1\CourseController;
use App\Http\Controllers\Api\V1\CourseOfferingController;
use App\Http\Controllers\Api\V1\CourseRoomController;
use App\Http\Controllers\Api\V1\CurriculumVersionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExportRunController;
use App\Http\Controllers\Api\V1\FacultyCourseController;
use App\Http\Controllers\Api\V1\GenderController;
use App\Http\Controllers\Api\V1\FacultyDesignationController;
use App\Http\Controllers\Api\V1\ProgramController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\ResearchActivityController;
use App\Http\Controllers\Api\V1\RoomTypeController;
use App\Http\Controllers\Api\V1\ScheduleExportController;
use App\Http\Controllers\Api\V1\SchedulingWindowController;
use App\Http\Controllers\Api\V1\SectionOfferingController;
use App\Http\Controllers\Api\V1\ScheduleVersionController;
use App\Http\Controllers\Api\V1\ScheduleGenerationController;
use App\Http\Controllers\Api\V1\WorkloadScheduleController;
use App\Http\Controllers\Api\V1\WorkloadPolicyController;
use App\Http\Controllers\Api\V1\WorkloadTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/up', function () {
    return response()->json(['api_status' => 'up'], 200);
});

// Public routes: no token needed
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password');
});

// Protected routes: auth:sanctum only authenticates (401), throttle:api limits each user. Policies authorize (403)
// through Form Requests for POST/PATCH/PUT and Gate::authorize() for GET/DELETE.
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::apiResource('faculty-designations', FacultyDesignationController::class)->except('show');
    Route::apiResource('faculty-courses', FacultyCourseController::class)->only(['index', 'store', 'destroy'])->parameters(['faculty-courses' => 'entry']);
    Route::apiResource('course-rooms', CourseRoomController::class)->only(['index', 'store', 'destroy'])->parameters(['course-rooms' => 'entry']);
    Route::patch('course-rooms/{entry}', [CourseRoomController::class, 'update']);
    Route::get('academic-terms/{academic_term}/scheduling-windows', [SchedulingWindowController::class, 'index']);
    Route::post('academic-terms/{academic_term}/scheduling-windows', [SchedulingWindowController::class, 'store']);
    Route::delete('academic-terms/{academic_term}/scheduling-windows/{window}', [SchedulingWindowController::class, 'destroy'])->whereNumber('window');
    Route::get('academic-terms/{academic_term}/schedule-versions', [ScheduleVersionController::class, 'index']);
    Route::post('academic-terms/{academic_term}/schedule-versions', [ScheduleVersionController::class, 'store']);
    Route::get('academic-terms/{academic_term}/schedule-versions/{version}', [ScheduleVersionController::class, 'show'])->whereNumber('version');
    Route::post('academic-terms/{academic_term}/schedule-versions/{version}/publish', [ScheduleVersionController::class, 'publish'])->whereNumber('version');
    Route::post('academic-terms/{academic_term}/schedule-versions/{version}/archive', [ScheduleVersionController::class, 'archive'])->whereNumber('version');
    Route::get('audit-logs', [AuditLogController::class, 'index']);
    Route::get('academic-terms/{academic_term}/workload-calendar', \App\Http\Controllers\Api\V1\WorkloadCalendarController::class);
    Route::post('academic-terms/{academic_term}/faculty/{user}/research-activities/preview', [ResearchActivityController::class, 'preview']);
    Route::post('academic-terms/{academic_term}/faculty/{user}/research-activities/{activity}/preview', [ResearchActivityController::class, 'preview'])->whereNumber('activity');
    Route::get('academic-terms/{academic_term}/dashboard', [DashboardController::class, 'show']);
    Route::post('academic-terms/{academic_term}/export-runs', [ExportRunController::class, 'store'])->middleware('throttle:exports');
    Route::get('export-runs/{exportRun}', [ExportRunController::class, 'show']);
    Route::get('export-runs/{exportRun}/download', [ExportRunController::class, 'download']);
    Route::get('academic-terms/{academic_term}/exports/faculty', [ScheduleExportController::class, 'faculty'])->middleware('throttle:exports');
    Route::get('academic-terms/{academic_term}/exports/sections', [ScheduleExportController::class, 'sections'])->middleware('throttle:exports');
    Route::get('academic-terms/{academic_term}/exports/complete', [ScheduleExportController::class, 'complete'])->middleware('throttle:exports');
    Route::get('deepseek-keys', [\App\Http\Controllers\Api\V1\DeepSeekKeyController::class, 'collection']);
    Route::post('deepseek-keys', [\App\Http\Controllers\Api\V1\DeepSeekKeyController::class, 'store']);
    Route::patch('deepseek-keys/{key}', [\App\Http\Controllers\Api\V1\DeepSeekKeyController::class, 'update'])->whereUuid('key');
    Route::delete('deepseek-keys/{key}', [\App\Http\Controllers\Api\V1\DeepSeekKeyController::class, 'destroy'])->whereUuid('key');
    Route::get('academic-terms/{academic_term}/generation-runs', [ScheduleGenerationController::class, 'index']);
    Route::get('academic-terms/{academic_term}/generation-preflight', [ScheduleGenerationController::class, 'preflight']);
    Route::post('academic-terms/{academic_term}/generation-runs', [ScheduleGenerationController::class, 'store'])->middleware('throttle:generation');
    Route::get('academic-terms/{academic_term}/generation-runs/{run}', [ScheduleGenerationController::class, 'show'])->whereUuid('run');
    Route::get('academic-terms/{academic_term}/faculty', [FacultyDesignationController::class, 'faculty']);
    Route::get('academic-terms/{academic_term}/faculty/{user}', [FacultyDesignationController::class, 'show']);
    Route::put('academic-terms/{academic_term}/faculty/{user}/designation', [FacultyDesignationController::class, 'assign']);
    Route::post('academic-terms/{academic_term}/faculty/{user}/research-activities', [ResearchActivityController::class, 'store']);
    Route::put('academic-terms/{academic_term}/faculty/{user}/research-activities/{activity}', [ResearchActivityController::class, 'update'])->whereNumber('activity');
    Route::delete('academic-terms/{academic_term}/faculty/{user}/research-activities/{activity}', [ResearchActivityController::class, 'destroy'])->whereNumber('activity');
    Route::get('academic-terms/{academic_term}/workload-policies/{faculty_designation}', [WorkloadPolicyController::class, 'show'])->withTrashed();
    Route::put('academic-terms/{academic_term}/workload-policies/{faculty_designation}', [WorkloadPolicyController::class, 'update']);

    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });

    // academic terms
    Route::apiResource('academic-terms', AcademicTermController::class)->except('update');
    Route::patch('academic-terms/{academic_term}', [AcademicTermController::class, 'update']);
    Route::put('academic-terms/{academic_term}', [AcademicTermController::class, 'replace']);
    Route::post('academic-terms/{academic_term}/archive', [AcademicTermController::class, 'archive']);
    Route::post('academic-terms/{academic_term}/reopen', [AcademicTermController::class, 'reopen']);

    // buildings
    Route::apiResource('buildings', BuildingController::class)->except('update');
    Route::patch('buildings/{building}', [BuildingController::class, 'update']);
    Route::put('buildings/{building}', [BuildingController::class, 'replace']);

    Route::apiResource('genders', GenderController::class)->except('update');
    Route::patch('genders/{gender}', [GenderController::class, 'update']);
    Route::put('genders/{gender}', [GenderController::class, 'replace']);
    Route::apiResource('roles', RoleController::class)->except('update');
    Route::patch('roles/{role}', [RoleController::class, 'update']);
    Route::put('roles/{role}', [RoleController::class, 'replace']);
    Route::apiResource('workload-types', WorkloadTypeController::class)->except('update');
    Route::patch('workload-types/{workload_type}', [WorkloadTypeController::class, 'update']);
    Route::put('workload-types/{workload_type}', [WorkloadTypeController::class, 'replace']);
    Route::apiResource('room-types', RoomTypeController::class)->except('update');
    Route::patch('room-types/{room_type}', [RoomTypeController::class, 'update']);
    Route::put('room-types/{room_type}', [RoomTypeController::class, 'replace']);
    Route::apiResource('courses', CourseController::class)->except('update');
    Route::patch('courses/{course}', [CourseController::class, 'update']);
    Route::put('courses/{course}', [CourseController::class, 'replace']);
    Route::apiResource('course-offerings', CourseOfferingController::class)->except('update');
    Route::patch('course-offerings/{course_offering}', [CourseOfferingController::class, 'update']);
    Route::put('course-offerings/{course_offering}', [CourseOfferingController::class, 'replace']);
    Route::get('programs/{program}/curriculums', [CurriculumVersionController::class, 'index']);
    Route::post('programs/{program}/curriculums', [CurriculumVersionController::class, 'store']);
    Route::patch('programs/{program}/curriculums/{curriculum}', [CurriculumVersionController::class, 'update']);
    Route::post('programs/{program}/curriculums/{curriculum}/publish', [CurriculumVersionController::class, 'publish']);
    Route::post('programs/{program}/curriculums/{curriculum}/retire', [CurriculumVersionController::class, 'retire']);
    Route::get('college-sections/{college_section}/curriculum-offerings', [SectionOfferingController::class, 'index']);
    Route::post('college-sections/{college_section}/curriculum-offerings', [SectionOfferingController::class, 'store']);
    Route::apiResource('programs', ProgramController::class)->except('update');
    Route::patch('programs/{program}', [ProgramController::class, 'update']);
    Route::put('programs/{program}', [ProgramController::class, 'replace']);
    Route::apiResource('college-sections', CollegeSectionController::class)->except('update');
    Route::patch('college-sections/{college_section}', [CollegeSectionController::class, 'update']);
    Route::put('college-sections/{college_section}', [CollegeSectionController::class, 'replace']);

    Route::apiResource('rooms', RoomController::class)->except('update');
    Route::patch('rooms/{room}', [RoomController::class, 'update']);
    Route::put('rooms/{room}', [RoomController::class, 'replace']);

    Route::get('faculty-accounts', [UserController::class, 'facultyIndex']);
    Route::delete('faculty-accounts/{user}', [UserController::class, 'archiveFaculty']);
    Route::post('faculty-accounts/{user}/restore', [UserController::class, 'restoreFaculty'])->withTrashed();

    // users
    Route::apiResource('users', UserController::class)->except('update');
    Route::patch('users/{user}', [UserController::class, 'update']);
    Route::put('users/{user}', [UserController::class, 'replace']);
    
    Route::apiResource('workload-schedules', WorkloadScheduleController::class)->except('update');
    Route::post('workload-schedules/preview', [WorkloadScheduleController::class, 'preview']);
    Route::post('workload-schedules/{workload_schedule}/preview', [WorkloadScheduleController::class, 'previewUpdate']);
    Route::patch('workload-schedules/{workload_schedule}', [WorkloadScheduleController::class, 'update']);
    Route::post('workload-schedules/{workload_schedule}/restore', [WorkloadScheduleController::class, 'restore'])->withTrashed();
    Route::put('workload-schedules/{workload_schedule}', [WorkloadScheduleController::class, 'replace']);
});
