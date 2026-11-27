<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\CourseRoom;
use App\Models\FacultyCourse;
use App\Models\Room;
use App\Models\WorkloadSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\ValidationException;

final class ScheduleValidation
{
    public static function validate(WorkloadSchedule $entry, ?int $researchBlockId = null, ?int $excludeActivity = null): void
    {
        $errors = [];
        $offering = $entry->course_offering_id === null ? null : CourseOffering::query()
            ->with('collegeSection')->find($entry->course_offering_id);
        $room = $entry->room_id === null ? null : Room::query()->find($entry->room_id);

        if (strtotime($entry->time_end) <= strtotime($entry->time_start)) {
            $errors['time_end'] = 'End time must be after start time.';
        }
        if ($entry->is_on_site && $room === null) {
            $errors['room_id'] = 'Select a room for this on-site session.';
        }
        if ($entry->room_id !== null && $room === null) {
            $errors['room_id'] = 'Select an active room.';
        }
        if ($entry->course_offering_id !== null &&
            ($offering === null || $offering->academic_term_id !== $entry->academic_term_id)) {
            $errors['course_offering_id'] = 'Select an offering from this academic term.';
        }

        if ($offering !== null) {
            $facultyEligibility = FacultyCourse::query()->where('course_id', $offering->course_id);
            if ((clone $facultyEligibility)->withTrashed()->exists()
                && ! $facultyEligibility->where('faculty_id', $entry->faculty_id)->exists()) {
                $errors['faculty_id'] = 'This faculty member is not eligible to teach this course.';
            }
            if ($offering->required_room_type_id !== null && $room === null) {
                $errors['room_id'] = 'This offering requires a room of the configured type.';
            }
            if ($room !== null) {
                $roomEligibility = CourseRoom::query()->where('course_id', $offering->course_id);
                if ((clone $roomEligibility)->withTrashed()->exists()
                    && ! $roomEligibility->where('room_id', $room->id)->exists()) {
                    $errors['room_id'] = 'This room is not eligible for this course.';
                }
                if ($offering->required_room_type_id !== null && $offering->required_room_type_id !== $room->room_type_id) {
                    $errors['room_id'] = 'This offering requires a different room type.';
                }
                if ($room->capacity !== null && $room->capacity < $offering->collegeSection?->student_quantity) {
                    $errors['room_id'] = 'This room is too small for the section.';
                }
            }
        }

        $overlap = WorkloadSchedule::query()
            ->forTerm($entry->academic_term_id)->where('day', $entry->day)
            ->where('time_start', '<', $entry->time_end)->where('time_end', '>', $entry->time_start)
            ->when($entry->exists, fn ($query) => $query->whereKeyNot($entry->getKey()));

        if ((clone $overlap)->where('faculty_id', $entry->faculty_id)->exists()
            || self::researchOverlaps($entry, $researchBlockId, $excludeActivity)) {
            $errors['faculty_id'] ??= "This faculty member already has a session during {$entry->day} {$entry->time_start}–{$entry->time_end}.";
        }
        if ($room !== null && (clone $overlap)->where('room_id', $room->id)->exists()) {
            $errors['room_id'] ??= "This room is already booked during {$entry->day} {$entry->time_start}–{$entry->time_end}.";
        }
        if ($offering !== null && (clone $overlap)->whereHas('courseOffering',
            fn ($query) => $query->where('college_section_id', $offering->college_section_id))->exists()) {
            $errors['course_offering_id'] ??= "This section already has a session during {$entry->day} {$entry->time_start}–{$entry->time_end}.";
        }

        $windows = DB::table('scheduling_windows')->where('academic_term_id', $entry->academic_term_id);
        if (! self::fitsWindow((clone $windows)->where('kind', 'operating'), $entry)) {
            $errors['time_start'] ??= 'This session falls outside operating hours.';
        }
        foreach (['faculty_id' => $entry->faculty_id, 'room_id' => $room?->id] as $field => $id) {
            if ($id === null) {
                continue;
            }
            $resourceWindows = (clone $windows)->where($field, $id);
            if (! self::fitsWindow((clone $resourceWindows)->where('kind', 'available'), $entry)
                || self::windowOverlap($resourceWindows->where('kind', 'unavailable'), $entry)->exists()) {
                $errors[$field] ??= 'This resource is unavailable at that time.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public static function assertContactTime(string $termId): void
    {
        $incomplete = CourseOffering::query()->forTerm($termId)->with(['course', 'collegeSection.program', 'workloadSchedules'])
            ->get()->filter(fn (CourseOffering $offering) => $offering->scheduled_minutes < $offering->required_minutes);

        if ($incomplete->isNotEmpty()) {
            throw ValidationException::withMessages([
                'course_offerings' => $incomplete->map(fn (CourseOffering $offering) => sprintf(
                    '%s for %s needs %d more minutes per week (%d of %d scheduled).',
                    $offering->course?->course_code ?? $offering->id,
                    $offering->collegeSection?->label ?? $offering->college_section_id,
                    $offering->required_minutes - $offering->scheduled_minutes,
                    $offering->scheduled_minutes,
                    $offering->required_minutes,
                ))->sort()->values()->all(),
            ]);
        }
    }

    private static function fitsWindow(Builder $windows, WorkloadSchedule $entry): bool
    {
        return ! (clone $windows)->exists() || $windows->where('day', $entry->day)
            ->where(self::timeColumn('time_start'), '<=', $entry->time_start)
            ->where(self::timeColumn('time_end'), '>=', $entry->time_end)->exists();
    }

    private static function timeColumn(string $column): string|\Illuminate\Contracts\Database\Query\Expression
    {
        return DB::connection()->getDriverName() === 'sqlite' ? DB::raw("time($column)") : $column;
    }

    private static function windowOverlap(Builder $windows, WorkloadSchedule $entry, string $prefix = ''): Builder
    {
        return $windows->where($prefix.'day', $entry->day)
            ->where(self::timeColumn($prefix.'time_start'), '<', $entry->time_end)
            ->where(self::timeColumn($prefix.'time_end'), '>', $entry->time_start);
    }

    private static function researchOverlaps(WorkloadSchedule $entry, ?int $researchBlockId, ?int $excludeActivity): bool
    {
        $blocks = DB::table('research_blocks')->join('research_activities', 'research_activities.id', '=', 'research_blocks.research_activity_id')
            ->where('research_activities.academic_term_id', $entry->academic_term_id)
            ->where('research_activities.faculty_id', $entry->faculty_id)
            ->when($excludeActivity !== null, fn ($query) => $query->where('research_activity_id', '!=', $excludeActivity))
            ->when($researchBlockId !== null, fn ($query) => $query->where('research_blocks.id', '!=', $researchBlockId));

        return self::windowOverlap($blocks, $entry, 'research_blocks.')->exists();
    }
}
