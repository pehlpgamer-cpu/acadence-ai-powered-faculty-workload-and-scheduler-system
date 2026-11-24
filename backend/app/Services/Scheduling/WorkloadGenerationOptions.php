<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

final class WorkloadGenerationOptions
{
    public const array DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    private const array DEFAULTS = [
        'days' => self::DAYS,
        'start_time' => null,
        'end_time' => null,
        'max_lecture_minutes' => 120,
        'max_lab_minutes' => 180,
        'weekly_pattern' => 'balanced',
        'require_room' => false,
        'move_research' => true,
        'move_other' => true,
    ];

    public static function presets(): array
    {
        return [
            'balanced' => self::DEFAULTS,
            'weekday_daytime' => array_replace(self::DEFAULTS, [
                'days' => array_slice(self::DAYS, 0, 5), 'start_time' => '07:30', 'end_time' => '18:00',
                'require_room' => true,
            ]),
            'compact' => array_replace(self::DEFAULTS, [
                'days' => array_slice(self::DAYS, 0, 5), 'start_time' => '07:30', 'end_time' => '18:00',
                'max_lecture_minutes' => 180, 'max_lab_minutes' => 240, 'weekly_pattern' => 'compact',
                'move_research' => false, 'move_other' => false,
            ]),
            'spread' => array_replace(self::DEFAULTS, [
                'max_lecture_minutes' => 90, 'max_lab_minutes' => 120, 'weekly_pattern' => 'spread',
            ]),
        ];
    }

    public static function resolve(array $overrides = []): array
    {
        return array_replace(self::DEFAULTS, $overrides);
    }
}
