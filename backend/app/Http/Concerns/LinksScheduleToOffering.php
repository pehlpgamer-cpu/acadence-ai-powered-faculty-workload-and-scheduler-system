<?php

declare(strict_types=1);

namespace App\Http\Concerns;

use App\Models\CourseOffering;
use App\Models\WorkloadSchedule;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Teaching entries name the course offering they teach; course_id is derived
 * from it and never accepted from the client, so the two cannot disagree.
 */
trait LinksScheduleToOffering
{
    /**
     * @param  list<string>  $presence  [], ['present'] or ['sometimes']
     * @return array<string, array<mixed>>
     */
    protected function offeringLinkRules(array $presence): array
    {
        return [
            'course_offering_id' => [...$presence, 'nullable', 'uuid', Rule::exists('course_offerings', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * The offering must belong to the entry's term (sent or stored).
     *
     * @return Closure(Validator): void
     */
    protected function offeringMatchesTerm(): Closure
    {
        return function (Validator $validator): void {
            if ($validator->errors()->hasAny(['course_offering_id', 'academic_term_id'])) {
                return;
            }

            $schedule = $this->route('workload_schedule');
            $schedule = $schedule instanceof WorkloadSchedule ? $schedule : null;

            $offeringId = $this->has('course_offering_id')
                ? $this->input('course_offering_id')
                : $schedule?->course_offering_id;

            if ($offeringId === null) {
                return;
            }

            $termId = $this->input('academic_term_id', $schedule?->academic_term_id);

            if (! CourseOffering::query()->whereKey($offeringId)->where('academic_term_id', $termId)->exists()) {
                $validator->errors()->add('course_offering_id', 'The course offering belongs to a different academic term.');
            }
        };
    }

    /**
     * Validated attributes plus course_id taken from the offering.
     *
     * @return array<string, mixed>
     */
    public function scheduleAttributes(): array
    {
        $attributes = $this->validated();

        if (array_key_exists('course_offering_id', $attributes)) {
            $attributes['course_id'] = $attributes['course_offering_id'] === null
                ? null
                : CourseOffering::query()->whereKey($attributes['course_offering_id'])->value('course_id');
        }

        return $attributes;
    }
}
