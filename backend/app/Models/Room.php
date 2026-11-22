<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'room_type_id', 'building_id', 'capacity'])]
#[Table(keyType: 'string', incrementing: false)]
class Room extends Model
{
    /** @use HasFactory<\Database\Factories\RoomFactory> */
    use SoftDeletes, HasFactory, HasUuids;

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_rooms', 'room_id', 'course_id')
            ->using(CourseRoom::class)
            ->withPivot(['id', 'priority']);
    }

    public function workloadSchedules(): HasMany
    {
        return $this->hasMany(WorkloadSchedule::class);
    }
}
