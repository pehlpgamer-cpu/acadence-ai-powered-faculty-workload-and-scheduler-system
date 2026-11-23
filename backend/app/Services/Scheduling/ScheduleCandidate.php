<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

final class ScheduleCandidate
{
    public const INSTRUCTIONS = 'Propose weekly scheduling placements using only the supplied record IDs. '
        .'Meet required offering minutes, preserve locked and out-of-scope entries, and avoid all overlaps. '
        .'Honor faculty eligibility, room eligibility, room type, capacity and availability. '
        .'Keep each recorded research block duration and its associated faculty and activity. '
        .'When move_research_blocks is false, treat existing research blocks as fixed and return an empty research array. '
        .'Unscheduled research credit stays unscheduled. Do not exceed configured workload limits. Spread assignments across eligible faculty according to their available capacity. '
        .'Report constraints that prevent a complete timetable in unresolved.';

    public static function schema(): array
    {
        $time = [
            'day' => ['type' => 'string', 'enum' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']],
            'time_start' => ['type' => 'string'],
            'time_end' => ['type' => 'string'],
        ];

        return self::object([
            'teaching' => ['type' => 'array', 'items' => self::object([
                'course_offering_id' => ['type' => 'string'],
                'faculty_id' => ['type' => 'integer'],
                'room_id' => ['type' => ['string', 'null']],
                ...$time,
            ])],
            'research' => ['type' => 'array', 'items' => self::object([
                'research_block_id' => ['type' => 'integer'],
                ...$time,
            ])],
            'unresolved' => ['type' => 'array', 'items' => ['type' => 'string']],
        ]);
    }

    private static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => $properties,
            'required' => array_keys($properties),
        ];
    }
}
