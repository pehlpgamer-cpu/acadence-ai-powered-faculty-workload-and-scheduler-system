<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'academic_term_id',
    'is_on_site',
    'time_start',
    'time_end',
    'day',
    'workload_type_id',
    'faculty_id',
    'course_id',
    'room_id'
])]
#[Table(keyType: 'string', incrementing: false)]
class WorkloadSchedule extends Model
{
    /** @use HasFactory<\Database\Factories\WorkloadScheduleFactory> */
    use SoftDeletes, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'is_on_site' => 'boolean',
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
        return $this->belongsTo(User::class, 'faculty_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
