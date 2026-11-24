<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\WorkloadScheduleObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'academic_term_id',
    'standalone_term_id',
    'legacy_course_id',
    'is_on_site',
    'is_locked',
    'time_start',
    'time_end',
    'day',
    'workload_type_id',
    'faculty_id',
    'course_id',
    'course_offering_id',
    'room_id'
])]
#[Table(keyType: 'string', incrementing: false)]
#[ObservedBy(WorkloadScheduleObserver::class)]
class WorkloadSchedule extends Model
{
    /** @use HasFactory<\Database\Factories\WorkloadScheduleFactory> */
    use SoftDeletes, HasFactory, HasUuids;

    protected $appends = ['academic_term_id', 'course_id'];

    protected $hidden = ['standalone_term_id', 'legacy_course_id'];

    #[Scope]
    protected function forTerm(Builder $query, string|array|null $term): void
    {
        $query->where(fn (Builder $rows) => $rows->whereIn('standalone_term_id', (array) $term)
            ->orWhereHas('courseOffering', fn (Builder $offering) => $offering->forTerm((array) $term)));
    }

    #[Scope]
    protected function forCourse(Builder $query, string|array $course): void
    {
        $query->where(fn (Builder $rows) => $rows->whereIn('legacy_course_id', (array) $course)
            ->orWhereHas('courseOffering', fn (Builder $offering) => $offering->whereIn('course_id', (array) $course)));
    }

    protected function academicTermId(): Attribute
    {
        return Attribute::get(function (?string $stored): ?string {
            if ($stored !== null && $this->isDirty('academic_term_id')) {
                return $stored;
            }
            if ($this->course_offering_id !== null) {
                return $this->resolvedOffering()?->academic_term_id;
            }

            return $this->standalone_term_id ?? $stored
                ?? CourseOffering::withTrashed()->find($this->getRawOriginal('course_offering_id'))?->academic_term_id;
        });
    }

    protected function courseId(): Attribute
    {
        return Attribute::get(fn (?string $stored): ?string => $this->course_offering_id === null
            ? ($this->isDirty('course_id') ? $stored : $this->legacy_course_id ?? $stored)
            : $this->resolvedOffering()?->course_id);
    }

    public function save(array $options = []): bool
    {
        $this->standalone_term_id = $this->course_offering_id === null ? $this->academic_term_id : null;
        $this->legacy_course_id = $this->course_offering_id === null ? $this->course_id : null;
        if (in_array($this->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->attributes['academic_term_id'] = $this->resolvedOffering()?->academic_term_id ?? $this->standalone_term_id;
            $this->attributes['course_id'] = $this->resolvedOffering()?->course_id ?? $this->legacy_course_id;
        } else {
            unset($this->attributes['academic_term_id'], $this->attributes['course_id']);
        }

        return parent::save($options);
    }

    private function resolvedOffering(): ?CourseOffering
    {
        if ($this->relationLoaded('courseOffering') && $this->getRelation('courseOffering')?->id !== $this->course_offering_id) {
            $this->unsetRelation('courseOffering');
        }

        return $this->courseOffering;
    }

    protected function casts(): array
    {
        return [
            'is_on_site' => 'boolean',
            'is_locked' => 'boolean',
            'faculty_id' => 'integer',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function workloadType(): BelongsTo
    {
        return $this->belongsTo(WorkloadType::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'faculty_id')->withTrashed();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * The offering a teaching entry teaches; null for non-teaching entries.
     */
    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class)->withTrashed();
    }

    /**
     * Length of the weekly session in whole minutes.
     */
    protected function durationMinutes(): Attribute
    {
        return Attribute::get(fn (): int => intdiv(
            max(0, self::secondsOf($this->time_end) - self::secondsOf($this->time_start)),
            60,
        ));
    }

    private static function secondsOf(?string $time): int
    {
        if ($time === null || $time === '') {
            return 0;
        }

        [$hours, $minutes, $seconds] = array_map('intval', explode(':', $time) + [0, 0, 0]);

        return $hours * 3600 + $minutes * 60 + $seconds;
    }
}
