<?php

declare(strict_types=1);

namespace App\Permissions\V1;

use ReflectionClass;

/**
 * Central permission catalog. Keep exact names here; use the constants everywhere else.
 *
 * Format: "<resource>.<action>" grants the action on any record.
 *         "<resource>.owner.<action>" grants it only on records the user owns;
 *         the policy checks ownership. Names imply no hierarchy.
 */
final class Abilities
{
    public const USERS_INDEX = 'users.index';
    public const FACULTY_DESIGNATIONS_INDEX = 'faculty-designations.index';
    public const FACULTY_DESIGNATIONS_MANAGE = 'faculty-designations.manage';
    public const FACULTY_DESIGNATIONS_ASSIGN = 'faculty-designations.assign';
    public const WORKLOAD_POLICIES_MANAGE = 'workload-policies.manage';
    public const RESEARCH_ACTIVITIES_MANAGE = 'research-activities.manage';
    public const SCHEDULING_WINDOWS_MANAGE = 'scheduling-windows.manage';
    public const SCHEDULE_VERSIONS_INDEX = 'schedule-versions.index';
    public const SCHEDULE_VERSIONS_MANAGE = 'schedule-versions.manage';
    public const SCHEDULE_VERSIONS_PUBLISH = 'schedule-versions.publish';
    public const SCHEDULE_GENERATION_RUN = 'schedule-generation.run';
    public const SCHEDULE_EXPORTS_FACULTY = 'schedule-exports.faculty';
    public const SCHEDULE_EXPORTS_OWNER_FACULTY = 'schedule-exports.owner.faculty';
    public const SCHEDULE_EXPORTS_SECTIONS = 'schedule-exports.sections';
    public const SCHEDULE_EXPORTS_COMPLETE = 'schedule-exports.complete';
    public const AUDIT_LOGS_INDEX = 'audit-logs.index';
    public const DASHBOARD_SHOW = 'dashboard.show';
    public const USERS_SHOW = 'users.show';
    public const USERS_CREATE = 'users.create';
    public const USERS_UPDATE = 'users.update';
    public const USERS_REPLACE = 'users.replace';
    public const USERS_DELETE = 'users.delete';
    public const USERS_OWNER_SHOW = 'users.owner.show';
    public const USERS_OWNER_UPDATE = 'users.owner.update';
    public const USERS_OWNER_REPLACE = 'users.owner.replace';

    public const ACADEMIC_TERMS_INDEX = 'academic-terms.index';
    public const ACADEMIC_TERMS_SHOW = 'academic-terms.show';
    public const ACADEMIC_TERMS_CREATE = 'academic-terms.create';
    public const ACADEMIC_TERMS_UPDATE = 'academic-terms.update';
    public const ACADEMIC_TERMS_REPLACE = 'academic-terms.replace';
    public const ACADEMIC_TERMS_DELETE = 'academic-terms.delete';
    public const ACADEMIC_TERMS_ARCHIVE = 'academic-terms.archive';
    public const ACADEMIC_TERMS_REOPEN = 'academic-terms.reopen';

    public const PROGRAMS_INDEX = 'programs.index';
    public const PROGRAMS_SHOW = 'programs.show';
    public const PROGRAMS_CREATE = 'programs.create';
    public const PROGRAMS_UPDATE = 'programs.update';
    public const PROGRAMS_REPLACE = 'programs.replace';
    public const PROGRAMS_DELETE = 'programs.delete';

    public const COURSE_OFFERINGS_INDEX = 'course-offerings.index';
    public const COURSE_OFFERINGS_SHOW = 'course-offerings.show';
    public const COURSE_OFFERINGS_CREATE = 'course-offerings.create';
    public const COURSE_OFFERINGS_UPDATE = 'course-offerings.update';
    public const COURSE_OFFERINGS_REPLACE = 'course-offerings.replace';
    public const COURSE_OFFERINGS_DELETE = 'course-offerings.delete';

    public const BUILDINGS_INDEX = 'buildings.index';
    public const BUILDINGS_SHOW = 'buildings.show';
    public const BUILDINGS_CREATE = 'buildings.create';
    public const BUILDINGS_UPDATE = 'buildings.update';
    public const BUILDINGS_REPLACE = 'buildings.replace';
    public const BUILDINGS_DELETE = 'buildings.delete';

    public const ROLES_INDEX = 'roles.index';
    public const ROLES_SHOW = 'roles.show';
    public const ROLES_CREATE = 'roles.create';
    public const ROLES_UPDATE = 'roles.update';
    public const ROLES_REPLACE = 'roles.replace';
    public const ROLES_DELETE = 'roles.delete';

    public const ROOMS_INDEX = 'rooms.index';
    public const ROOMS_SHOW = 'rooms.show';
    public const ROOMS_CREATE = 'rooms.create';
    public const ROOMS_UPDATE = 'rooms.update';
    public const ROOMS_REPLACE = 'rooms.replace';
    public const ROOMS_DELETE = 'rooms.delete';

    public const ROOM_TYPES_INDEX = 'room-types.index';
    public const ROOM_TYPES_SHOW = 'room-types.show';
    public const ROOM_TYPES_CREATE = 'room-types.create';
    public const ROOM_TYPES_UPDATE = 'room-types.update';
    public const ROOM_TYPES_REPLACE = 'room-types.replace';
    public const ROOM_TYPES_DELETE = 'room-types.delete';

    public const GENDERS_INDEX = 'genders.index';
    public const GENDERS_SHOW = 'genders.show';
    public const GENDERS_CREATE = 'genders.create';
    public const GENDERS_UPDATE = 'genders.update';
    public const GENDERS_REPLACE = 'genders.replace';
    public const GENDERS_DELETE = 'genders.delete';

    public const COURSES_INDEX = 'courses.index';
    public const COURSES_SHOW = 'courses.show';
    public const COURSES_CREATE = 'courses.create';
    public const COURSES_UPDATE = 'courses.update';
    public const COURSES_REPLACE = 'courses.replace';
    public const COURSES_DELETE = 'courses.delete';

    public const COLLEGE_SECTIONS_INDEX = 'college-sections.index';
    public const COLLEGE_SECTIONS_SHOW = 'college-sections.show';
    public const COLLEGE_SECTIONS_CREATE = 'college-sections.create';
    public const COLLEGE_SECTIONS_UPDATE = 'college-sections.update';
    public const COLLEGE_SECTIONS_REPLACE = 'college-sections.replace';
    public const COLLEGE_SECTIONS_DELETE = 'college-sections.delete';

    public const WORKLOAD_TYPES_INDEX = 'workload-types.index';
    public const WORKLOAD_TYPES_SHOW = 'workload-types.show';
    public const WORKLOAD_TYPES_CREATE = 'workload-types.create';
    public const WORKLOAD_TYPES_UPDATE = 'workload-types.update';
    public const WORKLOAD_TYPES_REPLACE = 'workload-types.replace';
    public const WORKLOAD_TYPES_DELETE = 'workload-types.delete';

    public const WORKLOAD_SCHEDULES_INDEX = 'workload-schedules.index';
    public const WORKLOAD_SCHEDULES_SHOW = 'workload-schedules.show';
    public const WORKLOAD_SCHEDULES_CREATE = 'workload-schedules.create';
    public const WORKLOAD_SCHEDULES_UPDATE = 'workload-schedules.update';
    public const WORKLOAD_SCHEDULES_REPLACE = 'workload-schedules.replace';
    public const WORKLOAD_SCHEDULES_DELETE = 'workload-schedules.delete';
    public const WORKLOAD_SCHEDULES_RESTORE = 'workload-schedules.restore';
    public const WORKLOAD_SCHEDULES_OWNER_SHOW = 'workload-schedules.owner.show';
    public const WORKLOAD_SCHEDULES_OWNER_INDEX = 'workload-schedules.owner.index';

    public const COURSE_ROOMS_INDEX = 'course-rooms.index';
    public const COURSE_ROOMS_SHOW = 'course-rooms.show';
    public const COURSE_ROOMS_CREATE = 'course-rooms.create';
    public const COURSE_ROOMS_UPDATE = 'course-rooms.update';
    public const COURSE_ROOMS_REPLACE = 'course-rooms.replace';
    public const COURSE_ROOMS_DELETE = 'course-rooms.delete';

    public const FACULTY_COURSES_INDEX = 'faculty-courses.index';
    public const FACULTY_COURSES_SHOW = 'faculty-courses.show';
    public const FACULTY_COURSES_CREATE = 'faculty-courses.create';
    public const FACULTY_COURSES_UPDATE = 'faculty-courses.update';
    public const FACULTY_COURSES_REPLACE = 'faculty-courses.replace';
    public const FACULTY_COURSES_DELETE = 'faculty-courses.delete';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_values((new ReflectionClass(self::class))->getConstants());
    }
}
