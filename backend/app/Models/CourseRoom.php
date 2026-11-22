<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['course_id', 'room_id', 'priority'])]
#[Table(keyType: 'string', incrementing: false)]
class CourseRoom extends Pivot
{
    /** @use HasFactory<\Database\Factories\CourseRoomFactory> */
    use HasFactory, SoftDeletes, HasUuids;

    protected $table = 'course_rooms';
}
