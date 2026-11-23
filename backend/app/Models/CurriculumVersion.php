<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['program_id', 'version', 'name', 'status'])]
class CurriculumVersion extends Model
{
    use HasUuids;

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'curriculum_placements')->withPivot(['college_year', 'semester']);
    }
}
