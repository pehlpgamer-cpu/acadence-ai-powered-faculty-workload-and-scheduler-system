<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'course_code',
    'course_description',
    'lecture_minutes',
    'laboratory_minutes',
    'total_minutes',
    'units',
    'semester',
    'college_year',
])]
#[Table(keyType: 'string', incrementing: false)]
class Course extends Model
{
    /** @use HasFactory<\Database\Factories\CourseFactory> */
    use SoftDeletes, HasFactory, HasUuids;

    /** @var list<string> */
    protected $appends = ['weekly_minutes'];

    protected function casts(): array
    {
        return [
            'lecture_minutes' => 'integer',
            'laboratory_minutes' => 'integer',
            'total_minutes' => 'integer',
            'units' => 'integer',
            'semester' => 'integer',
            'college_year' => 'integer',
        ];
    }

    /**
     * Required weekly contact time: lecture + laboratory minutes.
     */
    protected function weeklyMinutes(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->lecture_minutes + (int) $this->laboratory_minutes);
    }

    /**
     * Term offerings of this catalog course (one per section).
     */
    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }

    /**
     * Faculty ELIGIBLE to teach this course. Actual teaching assignments are
     * workload schedule entries on a course offering, never this table.
     */
    public function facultyMembers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'faculty_courses', 'course_id', 'faculty_id')
            ->using(FacultyCourse::class)
            ->withPivot('id');
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'course_rooms', 'course_id', 'room_id')
            ->using(CourseRoom::class)
            ->withPivot(['id', 'priority']);
    }

    public function workloadSchedules(): Builder
    {
        return WorkloadSchedule::query()->forCourse($this->id);
    }
}
