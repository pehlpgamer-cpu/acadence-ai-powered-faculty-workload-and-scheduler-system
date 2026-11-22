<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['faculty_id', 'course_id'])]
#[Table(keyType: 'string', incrementing: false)]
class FacultyCourse extends Pivot
{
    use SoftDeletes, HasUuids;

    protected $table = 'faculty_courses';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'faculty_id' => 'integer',
        ];
    }
}
