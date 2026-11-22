<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class UserResource extends JsonApiResource
{
    public $attributes = [
        'email',
        'first_name',
        'middle_name',
        'last_name',
        'major',
        'birth_date',
        'workload_hours',
        'overload_priority',
        'approved_at',
    ];

    public $relationships = [
        // 'gender' => GenderResource::class,
        // 'userRoles' => UserRoleResource::class,
        // 'roles' => RoleResource::class,
        // 'facultyCourses' => FacultyCourseResource::class,
        // 'workloadSchedules' => WorkloadScheduleResource::class,
    ];
}