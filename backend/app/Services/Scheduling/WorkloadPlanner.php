<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Exceptions\GenerationFailed;
use App\Services\WorkloadPolicies;

final class WorkloadPlanner
{
    public function plan(array $input, array $hints = [], ?string $singleType = null): array
    {
        $options = $input['options'] ?? WorkloadGenerationOptions::resolve();
        $reserved = [];
        $fixedLoads = [];
        $committedMinutes = [];
        $limits = array_column($input['faculty'], 'workload_targets', 'id');
        foreach ($input['fixed_entries'] as $entry) {
            self::reserve($reserved, $entry['day'], self::resources($entry['faculty_id'], $entry['room_id'], $entry['section_id']),
                self::minute($entry['time_start']), self::minute($entry['time_end'], roundUp: true));
            if ($entry['course_offering_id'] === null) {
                $committedMinutes[$entry['faculty_id']] = ($committedMinutes[$entry['faculty_id']] ?? 0) + $entry['duration_minutes'];
            } else {
                self::addTeachingLoad($fixedLoads, $entry['faculty_id'], [
                    'kind' => 'teaching', 'id' => $entry['course_offering_id'],
                    'duration' => $entry['duration_minutes'], 'course_units' => $entry['course_units'],
                ]);
            }
        }

        $activityFaculty = array_column($input['research_activities'], 'faculty_id', 'id');
        $researchHints = array_column($hints['research'] ?? [], null, 'research_block_id');
        $flexible = [];
        foreach ($input['research_blocks'] as $block) {
            $faculty = $activityFaculty[$block->research_activity_id];
            $committedMinutes[$faculty] = ($committedMinutes[$faculty] ?? 0)
                + self::minute($block->time_end) - self::minute($block->time_start);
            if (! $input['move_research_blocks']) {
                self::reserve($reserved, $block->day, self::resources($faculty, null, null),
                    self::minute($block->time_start), self::minute($block->time_end, roundUp: true));

                continue;
            }
            $flexible[] = self::fixedResourceTask('research', (array) $block, $faculty, $researchHints[$block->id] ?? (array) $block);
        }
        foreach (($input['movable_workload'] ?? []) as $entry) {
            $faculty = $entry['faculty_id'];
            $committedMinutes[$faculty] = ($committedMinutes[$faculty] ?? 0) + $entry['duration_minutes'];
            $flexible[] = self::fixedResourceTask('workload', $entry, $faculty, $entry);
        }

        $windows = [
            'operating' => [], 'available' => [], 'unavailable' => [],
            'days' => array_intersect(WorkloadGenerationOptions::DAYS, $options['days']),
            'requested' => $options['start_time'] === null ? null : [[
                self::minute($options['start_time']), self::minute($options['end_time']),
            ]],
            'weekly_pattern' => $options['weekly_pattern'],
        ];
        foreach ($input['windows'] as $window) {
            $interval = [self::minute($window->time_start, roundUp: $window->kind !== 'unavailable'),
                self::minute($window->time_end, roundUp: $window->kind === 'unavailable')];
            if ($window->kind === 'operating') {
                $windows['operating'][$window->day][] = $interval;
            } else {
                $resource = $window->faculty_id !== null ? 'faculty:'.$window->faculty_id : 'room:'.$window->room_id;
                $windows[$window->kind][$resource][$window->day][] = $interval;
            }
        }

        // Try different block sizes and placement priorities before giving up on a dense term.
        $attempts = [
            [$options['max_lecture_minutes'], $options['max_lab_minutes'], true],
            [90, 120, false], [60, 90, false], [30, 60, false],
        ];
        foreach ($attempts as [$lectureSize, $labSize, $preferHints]) {
            $lectureSize = min($lectureSize, $options['max_lecture_minutes']);
            $labSize = min($labSize, $options['max_lab_minutes']);
            $occupied = $reserved;
            $loads = $fixedLoads;
            $tasks = [...$flexible, ...$this->teachingTasks($input, $hints['teaching'] ?? [], $lectureSize, $labSize, $singleType, (bool) $options['require_room'])];
            usort($tasks, fn ($a, $b) => [count($a['faculty']) * count($a['rooms']), -$a['duration']]
                <=> [count($b['faculty']) * count($b['rooms']), -$b['duration']]);

            $placements = [];
            foreach ($tasks as $task) {
                $placement = $this->placements($task, $windows, $occupied, $loads, $limits, $committedMinutes, $preferHints)[0] ?? null;
                if ($placement === null) {
                    $failed = $task['label'];

                    continue 2;
                }

                [$day, $start, $faculty, , $resources] = $placement;
                self::addTeachingLoad($loads, $faculty, $task);
                self::reserve($occupied, $day, $resources, $start, $start + $task['duration']);
                $placements[] = $placement;
            }

            return self::candidate($tasks, $placements);
        }

        // Revisit earlier decisions in hard cases, within a bounded search budget.
        $budget = 240;
        if (count($tasks) <= 120 && ($placements = $this->search($tasks, 0, $windows, $reserved, $fixedLoads, $limits, $committedMinutes, $budget)) !== null) {
            return self::candidate($tasks, $placements);
        }

        throw new GenerationFailed("No conflict-free placement was found for {$failed}. Review generation settings, faculty workload limits, availability, eligible rooms, and locked entries.");
    }

    private static function candidate(array $tasks, array $placements): array
    {
        $candidate = ['teaching' => [], 'research' => [], 'workload' => [], 'unresolved' => []];
        foreach ($placements as $index => [$day, $start, $faculty, $room]) {
            $task = $tasks[$index];
            $times = ['day' => $day, 'time_start' => self::clock($start), 'time_end' => self::clock($start + $task['duration'])];
            $candidate[$task['kind']][] = $times + match ($task['kind']) {
                'teaching' => ['course_offering_id' => $task['id'], 'faculty_id' => $faculty,
                    'room_id' => $room, 'workload_type_id' => $task['type_id']],
                'research' => ['research_block_id' => $task['id']],
                'workload' => ['entry_id' => $task['id']],
            };
        }

        return $candidate;
    }

    private function search(array $tasks, int $index, array $windows, array $occupied, array $loads, array $limits, array $committedMinutes, int &$budget): ?array
    {
        if ($index === count($tasks)) {
            return [];
        }
        if (--$budget < 0) {
            return null;
        }

        $task = $tasks[$index];
        foreach ($this->placements($task, $windows, $occupied, $loads, $limits, $committedMinutes, false, limit: 4) as $placement) {
            [$day, $start, $faculty, , $resources] = $placement;
            $nextLoads = $loads;
            self::addTeachingLoad($nextLoads, $faculty, $task);
            $next = $occupied;
            self::reserve($next, $day, $resources, $start, $start + $task['duration']);
            $rest = $this->search($tasks, $index + 1, $windows, $next, $nextLoads, $limits, $committedMinutes, $budget);
            if ($rest !== null) {
                return [$placement, ...$rest];
            }
            if ($budget <= 0) {
                break;
            }
        }

        return null;
    }

    private function teachingTasks(array $input, array $hints, int $lectureSize, int $labSize, ?string $singleType, bool $requireRoom): array
    {
        $types = $singleType === null ? $input['teaching_types'] : ['selected type' => $singleType];
        $locked = collect($input['fixed_entries'])->where('is_locked', true)->groupBy('course_offering_id');
        $facultyRules = collect($input['faculty_eligibility'])->groupBy('course_id');
        $roomRules = collect($input['room_eligibility'])->groupBy('course_id');
        $preferences = collect($hints)->groupBy('course_offering_id');
        $facultyIds = array_column($input['faculty'], 'id');
        $tasks = [];
        foreach ($input['offerings'] as $offering) {
            $id = $offering['id'];
            $label = implode(' / ', array_filter([$offering['course_code'], $offering['section_label']])) ?: $id;
            $required = $singleType === null
                ? ['lecture' => $offering['lecture_minutes'], 'laboratory' => $offering['laboratory_minutes']]
                : ['selected type' => $offering['required_minutes']];
            $untypedMinutes = 0;
            foreach ($locked->get($id, []) as $entry) {
                $type = array_search($entry['workload_type_id'], $types, strict: true);
                if ($type === false) {
                    $untypedMinutes += $entry['duration_minutes'];
                } else {
                    $required[$type] -= $entry['duration_minutes'];
                }
            }
            $eligibleFaculty = $facultyRules->get($offering['course_id']);
            $faculty = $eligibleFaculty === null ? $facultyIds : array_values(array_intersect(
                $facultyIds, $eligibleFaculty->whereNull('deleted_at')->pluck('faculty_id')->all(),
            ));
            $eligibleRooms = $roomRules->get($offering['course_id'])?->whereNull('deleted_at')->pluck('room_id')->all();
            foreach ($required as $type => $minutes) {
                if ($minutes < 0) {
                    throw new GenerationFailed("{$label} has more locked {$type} minutes than required. Edit or unlock those entries.", retryable: false);
                }
                $covered = min($untypedMinutes, $minutes);
                $untypedMinutes -= $covered;
                $minutes -= $covered;
                if ($minutes === 0) {
                    continue;
                }
                if (! isset($types[$type])) {
                    throw new GenerationFailed("Add the {$type} workload type in Workload Settings before generating {$label}.", retryable: false);
                }
                $roomType = $offering['required_room_type_id'];
                $roomTypes = $roomType !== null ? [$roomType] : ($type === 'laboratory' ? $input['laboratory_room_types'] : null);
                $rooms = [];
                foreach ($input['rooms'] as $room) {
                    if (($eligibleRooms === null || in_array($room['id'], $eligibleRooms, true))
                        && ($roomTypes === null || in_array($room['room_type_id'], $roomTypes, true))
                        && ($room['capacity'] === null || $room['capacity'] >= $offering['student_count'])) {
                        $rooms[] = $room['id'];
                    }
                }
                if ($roomTypes === null && ! $requireRoom) {
                    $rooms[] = null;
                }
                if ($faculty === [] || $rooms === []) {
                    throw new GenerationFailed("{$label} has no eligible faculty or room for its {$type} workload.", retryable: false);
                }

                $isLab = $type === 'laboratory' || $types[$type] === ($input['laboratory_type_id'] ?? null);
                $count = (int) ceil($minutes / ($isLab ? $labSize : $lectureSize));
                $offeringHints = $preferences->get($id, collect())->values();
                for ($block = 0; $block < $count; $block++) {
                    $duration = (int) ceil($minutes / ($count - $block));
                    $minutes -= $duration;
                    $tasks[] = ['kind' => 'teaching', 'id' => $id, 'label' => "$label ($type, {$duration} min)",
                        'type_id' => $types[$type], 'course_units' => $offering['course_units'], 'duration' => $duration, 'faculty' => $faculty, 'rooms' => $rooms,
                        'section' => $offering['section_id'], 'hint' => $offeringHints->get($block, [])];
                }
            }
        }

        return $tasks;
    }

    private static function fixedResourceTask(string $kind, array $entry, int $faculty, array $hint): array
    {
        $duration = self::minute($entry['time_end']) - self::minute($entry['time_start']);

        return ['kind' => $kind, 'id' => $entry['id'], 'label' => "{$kind} block {$entry['id']} ({$duration} min)",
            'duration' => $duration, 'faculty' => [$faculty], 'rooms' => [$entry['room_id'] ?? null],
            'section' => null, 'hint' => $hint];
    }

    private function placements(array $task, array $windows, array $occupied, array $loads, array $limits, array $committedMinutes, bool $preferHints, int $limit = 1): array
    {
        $hint = $task['hint'];
        $best = [];
        $bestForFaculty = [];
        if ($task['duration'] <= 0) {
            return [];
        }

        foreach ($task['faculty'] as $faculty) {
            $teachingScore = self::teachingScore($task, $faculty, $loads, $limits, $committedMinutes[$faculty] ?? 0);
            if ($teachingScore === null) {
                continue;
            }
            foreach ($task['rooms'] as $room) {
                $resources = self::resources($faculty, $room, $task['section']);
                foreach ($windows['days'] as $dayIndex => $day) {
                    $gaps = $windows['operating'] === [] ? [[0, 1439]] : ($windows['operating'][$day] ?? []);
                    if ($windows['requested'] !== null) {
                        $gaps = self::intersect($gaps, $windows['requested']);
                    }
                    foreach ($resources as $resource) {
                        if (isset($windows['available'][$resource])) {
                            $allowed = $windows['available'][$resource][$day] ?? [];
                            $gaps = self::intersect($gaps, $allowed);
                        }
                        $gaps = self::subtract($gaps, [
                            ...($windows['unavailable'][$resource][$day] ?? []),
                            ...($occupied[$resource][$day] ?? []),
                        ]);
                    }

                    foreach ($gaps as [$from, $to]) {
                        $lastStart = $to - $task['duration'];
                        if ($lastStart < $from) {
                            continue;
                        }
                        $start = min(max(450, $from), $lastStart);
                        $sameDay = ($hint['day'] ?? null) === $day;
                        if ($sameDay && ($preferHints || $task['kind'] !== 'teaching')) {
                            $wanted = self::minute($hint['time_start']);
                            if ($wanted >= $from && $wanted <= $lastStart) {
                                $start = $wanted;
                            }
                        }

                        $starts = $limit === 1 ? [$start] : array_unique([$start, $lastStart, $from]);
                        foreach ($starts as $option) {
                            $afterHours = $option < 450 || $option + $task['duration'] > 1080;
                            $preferenceScore = ($dayIndex > 4 ? 160 : 0) + $dayIndex * 4 + intdiv($option, 15)
                                + ($room === null && $task['kind'] === 'teaching' ? 100 : 0)
                                + count($occupied['faculty:'.$faculty][$day] ?? []) * 6;
                            if ($preferHints || $task['kind'] !== 'teaching') {
                                $preferenceScore -= ($sameDay && $option === self::minute($hint['time_start']) ? ($task['kind'] === 'teaching' ? 35 : 200) : 0)
                                    + ((int) ($hint['faculty_id'] ?? -1) === $faculty ? 18 : 0)
                                    + ($room !== null && ($hint['room_id'] ?? null) === $room ? 12 : 0);
                            }

                            // Faculty balance takes precedence over the AI and day/time preferences.
                            $dailyBlocks = count($occupied['faculty:'.$faculty][$day] ?? []);
                            $weekdayPriority = match ($windows['weekly_pattern']) {
                                'compact' => $dailyBlocks === 0 ? 1 : 0,
                                'spread' => $dailyBlocks,
                                default => 0,
                            };
                            $score = [$afterHours && $windows['operating'] === [], ...$teachingScore, $weekdayPriority, $preferenceScore];
                            $placement = [$score, [$day, $option, $faculty, $room, $resources]];
                            if ($limit > 1 && (! isset($bestForFaculty[$faculty]) || $score < $bestForFaculty[$faculty][0])) {
                                $bestForFaculty[$faculty] = $placement;
                            }
                            if (count($best) >= $limit && $score >= end($best)[0]) {
                                continue;
                            }
                            $best[] = $placement;
                            usort($best, fn ($a, $b) => $a[0] <=> $b[0]);
                            if (count($best) > $limit) {
                                array_pop($best);
                            }
                        }

                    }
                }
            }
        }

        $placements = array_column($best, 1);
        // Backtracking can try another faculty member even when one person ranks first at several times.
        usort($bestForFaculty, fn ($a, $b) => $a[0] <=> $b[0]);
        foreach (array_column(array_slice($bestForFaculty, 0, $limit), 1) as $placement) {
            if (! in_array($placement, $placements, true)) {
                $placements[] = $placement;
            }
        }

        return $placements;
    }

    private static function addTeachingLoad(array &$loads, int $faculty, array $task): void
    {
        if (($task['kind'] ?? null) !== 'teaching') {
            return;
        }

        $loads[$faculty] ??= ['minutes' => 0, 'units' => []];
        $loads[$faculty]['minutes'] += $task['duration'];
        $loads[$faculty]['units'][$task['id']] ??= (float) $task['course_units'];
    }

    private static function teachingScore(array $task, int $faculty, array $loads, array $limits, int $committedMinutes): ?array
    {
        if ($task['kind'] !== 'teaching') {
            return [0, false, 0];
        }

        $newOffering = ! isset($loads[$faculty]['units'][$task['id']]);
        self::addTeachingLoad($loads, $faculty, $task);
        $load = $loads[$faculty];
        $policy = $limits[$faculty] ?? null;
        $assessment = $policy === null ? null
            : WorkloadPolicies::assessTeachingTotals($load['minutes'], array_sum($load['units']), $policy);

        if (($assessment['status'] ?? null) === 'exceeded') {
            return null;
        }

        // Prefer a lower share of available capacity, using contact time when no rate is configured.
        $limit = (float) ($assessment['limit'] ?? 0);
        $share = $limit > 0 ? (float) $assessment['actual'] / $limit : $load['minutes'] / 1200;

        return [round($share, 5), $newOffering, $load['minutes'] + $committedMinutes];
    }

    private static function intersect(array $left, array $right): array
    {
        $result = [];
        foreach ($left as [$start, $end]) {
            foreach ($right as [$allowedStart, $allowedEnd]) {
                $from = max($start, $allowedStart);
                $to = min($end, $allowedEnd);
                if ($from < $to) {
                    $result[] = [$from, $to];
                }
            }
        }

        return $result;
    }

    private static function subtract(array $gaps, array $blocked): array
    {
        foreach ($blocked as [$start, $end]) {
            $next = [];
            foreach ($gaps as [$from, $to]) {
                if ($end <= $from || $start >= $to) {
                    $next[] = [$from, $to];

                    continue;
                }
                if ($from < $start) {
                    $next[] = [$from, $start];
                }
                if ($end < $to) {
                    $next[] = [$end, $to];
                }
            }
            $gaps = $next;
        }

        return $gaps;
    }

    private static function resources(int $faculty, ?string $room, ?string $section): array
    {
        return array_filter(['faculty:'.$faculty, $room === null ? null : 'room:'.$room, $section === null ? null : 'section:'.$section]);
    }

    private static function reserve(array &$occupied, string $day, array $resources, int $start, int $end): void
    {
        foreach ($resources as $resource) {
            $occupied[$resource][$day][] = [$start, $end];
        }
    }

    private static function minute(string $time, bool $roundUp = false): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2)
            + ($roundUp && (int) substr($time, 6, 2) > 0 ? 1 : 0);
    }

    private static function clock(int $minute): string
    {
        return sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
    }
}
