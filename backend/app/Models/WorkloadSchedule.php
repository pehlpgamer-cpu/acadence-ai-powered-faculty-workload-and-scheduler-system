<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\WorkloadScheduleObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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

    /**
     * The offering a teaching entry teaches; null for non-teaching entries.
     */
    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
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
