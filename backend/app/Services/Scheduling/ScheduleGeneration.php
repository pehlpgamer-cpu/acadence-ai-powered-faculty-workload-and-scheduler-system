<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Exceptions\GenerationFailed;
use App\Const\RoleRecords;
use App\Models\CourseOffering;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\WorkloadType;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Services\WorkloadPolicies;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class ScheduleGeneration
{
    public function __construct(private ScheduleProvider $provider) {}

    public function propose(array $input, ?ScheduleProvider $provider = null): array
    {
        $candidate = ($provider ?? $this->provider)->propose($input);
        $formats = [
            'day' => ['required', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'time_start' => ['required', 'date_format:H:i'],
            'time_end' => ['required', 'date_format:H:i'],
        ];
        $rules = [
            'teaching' => ['present', 'array', 'list', 'max:3000'],
            'teaching.*' => ['required', 'array:course_offering_id,faculty_id,room_id,day,time_start,time_end'],
            'teaching.*.course_offering_id' => ['required', 'uuid'],
            'teaching.*.faculty_id' => ['required', 'integer'],
            'teaching.*.room_id' => ['present', 'nullable', 'uuid'],
            'research' => ['present', 'array', 'list', 'max:3000'],
            'research.*' => ['required', 'array:research_block_id,day,time_start,time_end'],
            'research.*.research_block_id' => ['required', 'integer', 'distinct'],
            'unresolved' => ['present', 'array', 'list', 'max:100'],
            'unresolved.*' => ['required', 'string', 'max:1000'],
        ];
        foreach (['teaching', 'research'] as $kind) {
            foreach ($formats as $field => $rule) {
                $rules["$kind.*.$field"] = $rule;
            }
            $rules["$kind.*.time_end"][] = "after:$kind.*.time_start";
        }

        $validator = Validator::make(self::normalizeTimes($candidate), $rules);
        if ($validator->fails()) {
            throw new GenerationFailed('Invalid schedule candidate. '.$validator->errors()->first());
        }

        return $validator->validated();
    }

    private static function normalizeTimes(array $candidate): array
    {
        foreach (['teaching', 'research'] as $kind) {
            if (! is_array($candidate[$kind] ?? null)) {
                continue;
            }

            foreach ($candidate[$kind] as $index => $row) {
                foreach (['time_start', 'time_end'] as $field) {
                    $time = is_array($row) ? ($row[$field] ?? null) : null;
                    if (is_string($time) && preg_match('/\A([01]?\d|2[0-3]):([0-5]\d)(?::00)?\z/', trim($time), $parts)) {
                        $candidate[$kind][$index][$field] = str_pad($parts[1], 2, '0', STR_PAD_LEFT).':'.$parts[2];
                    }
                }
            }
        }

        return $candidate;
    }

    public function inputs(string $termId, ?array $sectionIds = null, bool $allTypes = false, array $options = []): array
    {
        $offerings = CourseOffering::query()->forTerm($termId)
            ->when($sectionIds !== null, fn ($query) => $query->whereIn('college_section_id', $sectionIds))
            ->with(['course', 'collegeSection.program'])->orderBy('id')->get();
        $faculty = User::role(RoleRecords::ROLES['professor']['name'])->orderBy('id')->pluck('id');
        $assignments = DB::table('faculty_designation_assignments')->where('academic_term_id', $termId)
            ->whereIn('faculty_id', $faculty)->pluck('faculty_designation_id', 'faculty_id');
        $rooms = Room::query()->orderBy('id')->get(['id', 'room_type_id', 'capacity']);
        $courseIds = $offerings->pluck('course_id')->unique();
        $schedules = WorkloadSchedule::query()->forTerm($termId)->with(['courseOffering.collegeSection', 'course:id,units'])->orderBy('id')->get([
            'id', 'day', 'time_start', 'time_end', 'is_on_site', 'is_locked', 'faculty_id', 'room_id', 'course_offering_id', 'workload_type_id', 'standalone_term_id', 'legacy_course_id',
        ]);
        $schedules->each(fn (WorkloadSchedule $entry) => $entry->makeHidden('courseOffering'));
        $sectionByOffering = CourseOffering::query()->forTerm($termId)->pluck('college_section_id', 'id');
        $offeringIds = array_fill_keys($offerings->modelKeys(), true);
        $movable = $allTypes && $sectionIds === null && ($options['move_other'] ?? true)
            ? $schedules->filter(fn ($entry) => ! $entry->is_locked && $entry->course_offering_id === null
                && substr($entry->time_start, 5) === ':00' && substr($entry->time_end, 5) === ':00')
            : collect();
        $movableIds = array_fill_keys($movable->pluck('id')->all(), true);
        $fixedSchedules = $schedules->filter(fn ($entry) => $entry->is_locked || $entry->course_offering_id === null
            || ! isset($offeringIds[$entry->course_offering_id]))
            ->reject(fn ($entry) => isset($movableIds[$entry->id]));
        $types = $allTypes || $options !== [] ? WorkloadType::query()->orderBy('id')->pluck('id', 'type')
            ->mapWithKeys(fn (string $id, string $name) => [strtolower(trim($name)) => $id]) : collect();
        $policies = WorkloadPolicies::limitsForDesignations($termId, $assignments->values()->all());

        return [
            'term_id' => $termId,
            ...($allTypes ? [
                'all_types' => true,
                'teaching_types' => $types->only(['lecture', 'laboratory'])->all(),
                'laboratory_room_types' => RoomType::query()->whereRaw('LOWER(TRIM(type)) = ?', ['laboratory'])
                    ->orderBy('id')->pluck('id')->all(),
                'movable_workload' => $movable->map(fn ($entry) => [...$entry->toArray(), 'duration_minutes' => $entry->duration_minutes])->values()->all(),
            ] : []),
            'move_research_blocks' => $sectionIds === null && ($options['move_research'] ?? true),
            ...($options === [] ? [] : [
                'options' => WorkloadGenerationOptions::resolve($options),
                'laboratory_type_id' => $types->get('laboratory'),
            ]),
            'draft_fingerprint' => hash('sha256', $schedules->toJson(JSON_THROW_ON_ERROR)),
            'offerings' => $offerings->map(fn ($entry) => [
                'id' => $entry->id, 'course_id' => $entry->course_id, 'section_id' => $entry->college_section_id,
                'course_code' => $entry->course?->course_code,
                'section_label' => $entry->collegeSection?->label,
                'student_count' => $entry->collegeSection?->student_quantity, 'required_minutes' => $entry->required_minutes,
                'lecture_minutes' => (int) $entry->course?->lecture_minutes,
                'laboratory_minutes' => (int) $entry->course?->laboratory_minutes,
                'required_room_type_id' => $entry->required_room_type_id, 'course_units' => $entry->course?->units,
            ])->all(),
            'faculty' => $faculty->map(fn (int $id) => [
                'id' => $id, 'workload_targets' => $policies->get($assignments->get($id)),
            ])->all(),
            'rooms' => $rooms->toArray(),
            'faculty_eligibility' => DB::table('faculty_courses')->whereIn('course_id', $courseIds)
                ->orderBy('course_id')->orderBy('faculty_id')->get(['course_id', 'faculty_id', 'deleted_at'])->all(),
            'room_eligibility' => DB::table('course_rooms')->whereIn('course_id', $courseIds)
                ->orderBy('course_id')->orderBy('room_id')->get(['course_id', 'room_id', 'priority', 'deleted_at'])->all(),
            'windows' => DB::table('scheduling_windows')->where('academic_term_id', $termId)->orderBy('id')->get([
                'kind', 'faculty_id', 'room_id', 'day', 'time_start', 'time_end',
            ])->all(),
            'fixed_entries' => $fixedSchedules->map(fn ($entry) => [
                ...$entry->toArray(),
                'section_id' => $sectionByOffering->get($entry->course_offering_id),
                'duration_minutes' => $entry->duration_minutes,
                'course_units' => (float) $entry->course?->units,
            ])->values()->all(),
            'research_activities' => DB::table('research_activities')->where('academic_term_id', $termId)->orderBy('id')
                ->get(['id', 'faculty_id', 'credited_workload'])->all(),
            'research_blocks' => DB::table('research_blocks')->join('research_activities', 'research_activities.id', '=', 'research_blocks.research_activity_id')
                ->where('academic_term_id', $termId)->orderBy('research_blocks.id')->get([
                    'research_blocks.id', 'research_activity_id', 'day', 'time_start', 'time_end',
                ])->all(),
        ];
    }

    public function inputIssues(array $input): array
    {
        $issues = [];
        if ($input['offerings'] === [] && empty($input['movable_workload'])
            && (! $input['move_research_blocks'] || $input['research_blocks'] === [])) {
            $issues[] = 'Add an offering, scheduled research block, or movable workload entry in this scope.';
        }
        $faculty = array_column($input['faculty'], 'id');
        $facultyEligibility = collect($input['faculty_eligibility'])->groupBy('course_id');
        $roomEligibility = collect($input['room_eligibility'])->groupBy('course_id');
        $researchCredits = collect($input['research_activities'])->groupBy('faculty_id')
            ->map(fn ($activities) => $activities->sum('credited_workload'));
        $fixedTeaching = collect($input['fixed_entries'])->whereNotNull('course_offering_id')->groupBy('faculty_id');
        foreach ($input['faculty'] as $member) {
            $policy = $member['workload_targets'];
            if ($policy === null) {
                continue;
            }

            $facultyId = $member['id'];
            $actual = number_format((float) $researchCredits->get($facultyId, 0), 2, '.', '');
            if (WorkloadPolicies::assess($actual, (string) $policy->research_limit)['status'] === 'exceeded') {
                $issues[] = "Faculty #{$facultyId} has {$actual} {$policy->research_unit} of research above the {$policy->research_limit} limit. Adjust the research workload before generating.";
            }

            $entries = $fixedTeaching->get($facultyId, collect());
            $teaching = WorkloadPolicies::assessTeachingTotals(
                $entries->sum('duration_minutes'),
                (float) $entries->unique('course_offering_id')->sum('course_units'),
                $policy,
            );
            if (($teaching['status'] ?? null) === 'exceeded') {
                $issues[] = "Faculty #{$facultyId}'s retained teaching workload exceeds the limit ({$teaching['actual']} / {$teaching['limit']}). Edit or unlock retained entries, or include their sections.";
            }
        }

        $lockedMinutes = collect($input['fixed_entries'])->where('is_locked', true)
            ->whereNotNull('course_offering_id')->groupBy('course_offering_id')
            ->map(fn ($entries) => $entries->sum('duration_minutes'));
        foreach ($input['offerings'] as $offering) {
            $label = collect([$offering['course_code'], $offering['section_label']])->filter()->join(' / ');
            $label = $label !== '' ? $label : "Offering {$offering['id']}";
            $locked = $lockedMinutes->get($offering['id'], 0);
            if ($locked > $offering['required_minutes']) {
                $issues[] = "{$label} has {$locked} locked minutes but requires {$offering['required_minutes']}. Edit or unlock an entry before generating.";
            }
            $eligible = $facultyEligibility->get($offering['course_id']);
            if ($offering['course_units'] === null || $offering['student_count'] === null) {
                $issues[] = "{$label} is missing its course or section.";
            }
            if ($faculty === [] || ($eligible !== null &&
                $eligible->whereNull('deleted_at')->whereIn('faculty_id', $faculty)->isEmpty())) {
                $issues[] = "{$label} has no eligible faculty.";
            }
            if ($offering['required_room_type_id'] !== null) {
                $roomIds = $roomEligibility->get($offering['course_id'])?->whereNull('deleted_at')->pluck('room_id');
                $suitable = collect($input['rooms'])->where('room_type_id', $offering['required_room_type_id'])
                    ->contains(fn (array $room) => ($roomIds === null || $roomIds->contains($room['id']))
                        && ($room['capacity'] === null || $room['capacity'] >= $offering['student_count']));
                if (! $suitable) {
                    $issues[] = "{$label} has no suitable room.";
                }
            }
        }

        return $issues;
    }
}
