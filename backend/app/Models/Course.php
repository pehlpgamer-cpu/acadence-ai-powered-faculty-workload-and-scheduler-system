<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'course_code',
    'course_description',
    'total_hours',
    'weekly_hours',
    'units',
    'semester',
    'college_year'
])]
#[Table(keyType: 'string', incrementing: false)]
class Course extends Model
{
    /** @use HasFactory<\Database\Factories\CourseFactory> */
    use SoftDeletes, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'total_hours' => 'float',
            'weekly_hours' => 'float',
        ];
    }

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

    public function workloadSchedules(): HasMany
    {
        return $this->hasMany(WorkloadSchedule::class);
    }
}
