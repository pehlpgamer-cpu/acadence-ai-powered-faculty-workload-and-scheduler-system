<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CourseOfferingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One course taught to one section in one term. Teaching assignments are the
 * workload schedule entries that point here; eligibility is faculty_courses.
 *
 * Eager load `course` and `workloadSchedules` before reading the minute
 * totals, otherwise each row runs extra queries.
 */
#[Fillable(['academic_term_id', 'course_id', 'college_section_id', 'required_room_type_id', 'exception_reason'])]
#[Table(keyType: 'string', incrementing: false)]
class CourseOffering extends Model
{
    /** @use HasFactory<CourseOfferingFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** @var list<string> */
    protected $appends = ['academic_term_id', 'required_minutes', 'scheduled_minutes'];

    /** Totals are exposed; the raw entries are not. */
    protected $hidden = ['workloadSchedules', 'active_offering'];

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    protected function academicTermId(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->relationLoaded('collegeSection') && $this->getRelation('collegeSection')?->id !== $this->college_section_id) {
                $this->unsetRelation('collegeSection');
            }

            return $this->collegeSection?->academic_term_id;
        });
    }

    #[Scope]
    protected function forTerm(Builder $query, string|array $term): void
    {
        $query->whereHas('collegeSection', fn (Builder $section) => $section->whereIn('academic_term_id', (array) $term));
    }

    public function save(array $options = []): bool
    {
        if (in_array($this->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->attributes['academic_term_id'] = $this->academic_term_id;
        } else {
            unset($this->attributes['academic_term_id']);
        }

        return parent::save($options);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function collegeSection(): BelongsTo
    {
        return $this->belongsTo(CollegeSection::class)->withTrashed();
    }

    public function workloadSchedules(): HasMany
    {
        return $this->hasMany(WorkloadSchedule::class);
    }

    /**
     * Weekly contact minutes the course requires (lecture + laboratory).
     */
    protected function requiredMinutes(): Attribute
    {
        return Attribute::get(fn (): int => $this->course?->weekly_minutes ?? 0);
    }

    /**
     * Weekly minutes scheduled for THIS offering only.
     */
    protected function scheduledMinutes(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->workloadSchedules
            ->sum(fn (WorkloadSchedule $schedule): int => $schedule->duration_minutes));
    }
}
